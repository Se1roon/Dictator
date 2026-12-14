<?php

declare(strict_types=1);

/**
 * Development only: gives an account three demo servers with 30 days of history (a check every
 * minute, two past outages with their incidents and emails), so the charts have something to show.
 *
 *   docker compose exec php php bin/seed-demo.php you@example.com
 *
 * Running it again replaces that account's demo servers (names starting with "Demo · ").
 * The servers point at the test server, so the worker keeps checking them live afterwards.
 */

require_once dirname(__DIR__) . '/src/core/ErrorHandler.php';
require_once dirname(__DIR__) . '/src/repositories/IncidentRepository.php';
require_once dirname(__DIR__) . '/src/repositories/AlertSettingsRepository.php';
require_once dirname(__DIR__) . '/src/mail/AlertEmails.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

ErrorHandler::register(debug: false);

$email = $argv[1] ?? '';

if ($email === '') {
    fwrite(STDERR, "Usage: php bin/seed-demo.php <account email>\n");
    exit(1);
}

$db = Database::connection();
$db->setAttribute(PDO::ATTR_EMULATE_PREPARES, true); ## ? Lets the big INSERT below reuse placeholders

$user = $db->prepare('SELECT id, name FROM users WHERE lower(email) = lower(:email)');
$user->execute(['email' => $email]);
$user = $user->fetch();

if ($user === false) {
    fwrite(STDERR, "No account with the email $email. Register it first.\n");
    exit(1);
}

$userId = (int) $user['id'];
$settings = AlertSettingsRepository::getInstance()->forUser($userId);
$emails = AlertEmails::fromEnvironment();
$incidents = IncidentRepository::getInstance();

/**
 * outage: [days ago, start time (UTC), length in seconds, kind (http503 | timeout)] or null
 */
$demoServers = [
    ['name' => 'Demo · Production API', 'protocol' => 'https', 'endpoint' => 'http://testtarget:8000/health',
     'base' => 140, 'amplitude' => 25, 'noise' => 20, 'outage' => [6, '03:42:00', 518, 'http503']],
    ['name' => 'Demo · Payments service', 'protocol' => 'http', 'endpoint' => 'http://testtarget:8000/health',
     'base' => 95, 'amplitude' => 15, 'noise' => 30, 'outage' => [12, '10:18:00', 840, 'timeout']],
    ['name' => 'Demo · Database gateway', 'protocol' => 'tcp', 'endpoint' => 'testtarget:8000',
     'base' => 4, 'amplitude' => 1, 'noise' => 3, 'outage' => null],
];

$db->beginTransaction();

try {
    $deleted = $db->prepare("DELETE FROM servers WHERE user_id = :user_id AND name LIKE 'Demo · %'");
    $deleted->execute(['user_id' => $userId]);

    foreach ($demoServers as $demo) {
        $protocol = $demo['protocol'] === 'https' ? 'http' : $demo['protocol']; ## ? testtarget speaks plain HTTP

        $insert = $db->prepare(
            "INSERT INTO servers (user_id, name, protocol, endpoint, check_interval_seconds, status, created_at, next_check_at)
             VALUES (:user_id, :name, :protocol, :endpoint, 60, 'up', now() - interval '30 days', now())
             RETURNING id"
        );
        $insert->execute(['user_id' => $userId, 'name' => $demo['name'], 'protocol' => $protocol, 'endpoint' => $demo['endpoint']]);
        $serverId = (int) $insert->fetchColumn();

        [$outageStart, $outageEnd, $kind] = [null, null, 'none'];

        if ($demo['outage'] !== null) {
            [$daysAgo, $time, $length, $kind] = $demo['outage'];
            $outageStart = (new DateTimeImmutable('today', new DateTimeZone('UTC')))->modify("-$daysAgo days " . $time);
            $outageEnd = $outageStart->modify("+$length seconds");
        }

        ## ? A check every minute for 30 days: daily rhythm + noise + rare spikes; failures during the outage
        $checks = $db->prepare(
            "INSERT INTO checks (server_id, checked_at, is_up, response_ms, status_code, error)
             SELECT :server_id, t,
                    NOT in_outage,
                    CASE
                        WHEN in_outage AND :kind = 'timeout' THEN NULL
                        WHEN in_outage THEN 15 + floor(random() * 15)::int
                        ELSE greatest(1, round(:base + :amplitude * sin(2 * pi() * extract(epoch FROM t) / 86400)
                                              + random() * :noise
                                              + CASE WHEN random() < 0.003 THEN random() * :base * 1.5 ELSE 0 END))::int
                    END,
                    CASE
                        WHEN in_outage AND :kind = 'timeout' THEN NULL
                        WHEN in_outage THEN 503
                        WHEN :is_http THEN 200
                    END,
                    CASE
                        WHEN in_outage AND :kind = 'timeout' THEN 'Connection timeout'
                        WHEN in_outage THEN 'HTTP 503'
                    END
             FROM (
                 SELECT t, (t >= :outage_start AND t < :outage_end) AS in_outage
                 FROM generate_series(now() - interval '30 days', now() - interval '1 minute', interval '1 minute') AS t
             ) AS minutes"
        );
        $checks->execute([
            'server_id' => $serverId,
            'kind' => $kind,
            'base' => $demo['base'],
            'amplitude' => $demo['amplitude'],
            'noise' => $demo['noise'],
            'is_http' => $protocol === 'tcp' ? 'false' : 'true',
            'outage_start' => ($outageStart ?? new DateTimeImmutable('1970-01-01'))->format(DateTimeInterface::ATOM),
            'outage_end' => ($outageEnd ?? new DateTimeImmutable('1970-01-01'))->format(DateTimeInterface::ATOM),
        ]);

        ## ? The server's latest state, as the worker would have left it
        $db->prepare(
            'UPDATE servers s SET last_checked_at = c.checked_at, last_response_ms = c.response_ms,
                                  last_status_code = c.status_code, last_error = c.error
             FROM (SELECT * FROM checks WHERE server_id = :server_id ORDER BY checked_at DESC LIMIT 1) c
             WHERE s.id = :server_id2'
        )->execute(['server_id' => $serverId, 'server_id2' => $serverId]);

        if ($outageStart !== null) {
            $incident = $db->prepare(
                "INSERT INTO incidents (server_id, started_at, resolved_at, close_reason, cause, status_code)
                 VALUES (:server_id, :started_at, :resolved_at, 'recovered', :cause, :status_code)
                 RETURNING id"
            );
            $incident->execute([
                'server_id' => $serverId,
                'started_at' => $outageStart->format(DateTimeInterface::ATOM),
                'resolved_at' => $outageEnd->format(DateTimeInterface::ATOM),
                'cause' => $kind === 'timeout' ? 'Connection timeout' : 'HTTP 503',
                'status_code' => $kind === 'timeout' ? null : 503,
            ]);
            $incidentId = (int) $incident->fetchColumn();
            $saved = $incidents->find($incidentId);

            foreach ([
                'down' => [$emails->down($saved, $settings), $outageStart->modify('+60 seconds')],
                'recovery' => [$emails->recovery($saved, $settings), $outageEnd->modify('+1 second')],
            ] as $emailKind => [$message, $sentAt]) {
                $db->prepare(
                    "INSERT INTO notifications (user_id, incident_id, kind, recipient, subject, body, status, attempts, created_at, sent_at)
                     VALUES (:user_id, :incident_id, :kind, :recipient, :subject, :body, 'sent', 1, :created_at, :sent_at)"
                )->execute([
                    'user_id' => $userId,
                    'incident_id' => $incidentId,
                    'kind' => $emailKind,
                    'recipient' => $settings->recipientEmail,
                    'subject' => $message['subject'],
                    'body' => $message['body'],
                    'created_at' => $sentAt->format(DateTimeInterface::ATOM),
                    'sent_at' => $sentAt->format(DateTimeInterface::ATOM),
                ]);
            }
        }

        $count = $db->prepare('SELECT count(*) FROM checks WHERE server_id = :server_id');
        $count->execute(['server_id' => $serverId]);
        echo sprintf("%-26s %s checks%s\n", $demo['name'], number_format((int) $count->fetchColumn()), $outageStart !== null ? ', 1 outage' : '');
    }

    $db->commit();
} catch (\Throwable $exception) {
    $db->rollBack();
    throw $exception;
}

echo $deleted->rowCount() > 0 ? "Replaced the previous demo servers.\n" : '';
echo "Done. Open https://localhost:8443 and sign in as $email.\n";
