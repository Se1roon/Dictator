<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Database.php';
require_once dirname(__DIR__) . '/core/Password.php';
require_once dirname(__DIR__) . '/repositories/UserRepository.php';
require_once dirname(__DIR__) . '/repositories/IncidentRepository.php';
require_once dirname(__DIR__) . '/repositories/AlertSettingsRepository.php';
require_once dirname(__DIR__) . '/mail/AlertEmails.php';

/**
 * Demo data: two demo accounts (one per role) and servers with 30 days of history, so every page
 * has something to show. Used by bin/seed-demo.php (your own development database) and
 * bin/export-sql.php (database/dictator.sql).
 *
 * The demo passwords are public on purpose (README, "Konta demonstracyjne"). They exist only in
 * demo data and must never be used for a real account.
 */
final class DemoData
{
    public const ADMIN = [
        'name' => 'Demo Admin',
        'email' => 'admin@dictator.test', ## ? .test is reserved for testing: never a real mailbox
        'password' => 'DemoAdmin!2026',
        'role' => Role::Admin,
        'locale' => 'en',
    ];

    public const USER = [
        'name' => 'Demo User',
        'email' => 'user@dictator.test',
        'password' => 'DemoUser!2026',
        'role' => Role::User,
        'locale' => 'pl',
    ];

    /**
     * outage: [days ago, start time (UTC), length in seconds, kind (http503 | timeout)] or null.
     * history false: a server added just now, the worker checks it from scratch.
     * All of them point at the test server (docker/testtarget), so the worker keeps checking them live.
     */
    public const USER_SERVERS = [
        ['name' => 'Demo · Production API', 'protocol' => 'https', 'endpoint' => 'http://testtarget:8000/health',
         'base' => 140, 'amplitude' => 25, 'noise' => 20, 'outage' => [6, '03:42:00', 518, 'http503']],
        ['name' => 'Demo · Payments service', 'protocol' => 'http', 'endpoint' => 'http://testtarget:8000/health',
         'base' => 95, 'amplitude' => 15, 'noise' => 30, 'outage' => [12, '10:18:00', 840, 'timeout']],
        ['name' => 'Demo · Database gateway', 'protocol' => 'tcp', 'endpoint' => 'testtarget:8000',
         'base' => 4, 'amplitude' => 1, 'noise' => 3, 'outage' => null],
    ];

    public const EXTRA_USER_SERVERS = [
        ## ? Always answers 503: goes down a minute after start, with a live incident and an alert email
        ['name' => 'Demo · Legacy CRM', 'protocol' => 'http', 'endpoint' => 'http://testtarget:8000/status/503',
         'history' => false],
    ];

    public const ADMIN_SERVERS = [
        ['name' => 'Demo · Status page', 'protocol' => 'https', 'endpoint' => 'http://testtarget:8000/health',
         'base' => 60, 'amplitude' => 10, 'noise' => 15, 'outage' => [3, '21:05:00', 300, 'http503']],
    ];

    private readonly PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Both demo accounts with their servers, from scratch (existing demo accounts are replaced).
     *
     * @param int $historyStepSeconds one check per this many seconds in the history
     * @return list<string> what was created, for the output
     */
    public function seedAll(int $historyStepSeconds = 60): array
    {
        $ids = $this->createAccounts();

        $lines = [
            sprintf('%s <%s> (%s)', self::ADMIN['name'], self::ADMIN['email'], self::ADMIN['role']->value),
            sprintf('%s <%s> (%s)', self::USER['name'], self::USER['email'], self::USER['role']->value),
        ];

        return array_merge(
            $lines,
            $this->addServers($ids['user'], array_merge(self::USER_SERVERS, self::EXTRA_USER_SERVERS), $historyStepSeconds),
            $this->addServers($ids['admin'], self::ADMIN_SERVERS, $historyStepSeconds),
        );
    }

    /**
     * Creates the two demo accounts. An existing account with the same email is deleted first
     * (with everything it owns), so running this again always gives the same starting point.
     *
     * @return array{admin: int, user: int}
     */
    public function createAccounts(): array
    {
        $users = UserRepository::getInstance();
        $ids = [];

        foreach (['admin' => self::ADMIN, 'user' => self::USER] as $key => $account) {
            $this->db->prepare('DELETE FROM users WHERE lower(email) = lower(:email)')->execute(['email' => $account['email']]);

            $user = $users->create($account['name'], $account['email'], Password::hash($account['password']), $account['locale']);
            $users->setRole($user->id, $account['role']);

            ## ? Joined a month ago, like the history of their servers
            $this->db->prepare("UPDATE users SET created_at = now() - interval '31 days' WHERE id = :id")->execute(['id' => $user->id]);

            AlertSettingsRepository::getInstance()->save(
                new AlertSettings($user->id, $account['email'], true, true, AlertSettings::DEFAULT_THRESHOLD),
            );

            $ids[$key] = $user->id;
        }

        return $ids;
    }

    /**
     * Gives an account demo servers with 30 days of history: a daily rhythm in the response times,
     * noise, rare spikes, and an outage with its incident and emails. Replaces the account's earlier
     * demo servers (names starting with "Demo · ").
     *
     * @param list<array<string, mixed>> $servers e.g. self::USER_SERVERS
     * @return list<string> one line per server, for the output
     */
    public function addServers(int $userId, array $servers = self::USER_SERVERS, int $historyStepSeconds = 60): array
    {
        $settings = AlertSettingsRepository::getInstance()->forUser($userId);
        $lines = [];

        $this->db->beginTransaction();

        try {
            $this->db->prepare("DELETE FROM servers WHERE user_id = :user_id AND name LIKE 'Demo · %'")
                ->execute(['user_id' => $userId]);

            foreach ($servers as $demo)
                $lines[] = ($demo['history'] ?? true)
                    ? $this->addServerWithHistory($userId, $demo, $settings, $historyStepSeconds)
                    : $this->addNewServer($userId, $demo);

            $this->db->commit();
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }

        return $lines;
    }

    private function addNewServer(int $userId, array $demo): string
    {
        $this->db->prepare(
            "INSERT INTO servers (user_id, name, protocol, endpoint, check_interval_seconds, created_at, next_check_at)
             VALUES (:user_id, :name, :protocol, :endpoint, 60, now() - interval '1 hour', now())"
        )->execute(['user_id' => $userId, 'name' => $demo['name'], 'protocol' => $demo['protocol'], 'endpoint' => $demo['endpoint']]);

        return sprintf('%-26s no history yet (the worker checks it from now on)', $demo['name']);
    }

    private function addServerWithHistory(int $userId, array $demo, AlertSettings $settings, int $stepSeconds): string
    {
        $protocol = $demo['protocol'] === 'https' ? 'http' : $demo['protocol']; ## ? testtarget speaks plain HTTP

        $insert = $this->db->prepare(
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

        $this->insertChecks($serverId, $demo, $kind, $protocol !== 'tcp', $outageStart, $outageEnd, $stepSeconds);

        ## ? The server's latest state, as the worker would have left it
        $this->db->prepare(
            'UPDATE servers s SET last_checked_at = c.checked_at, last_response_ms = c.response_ms,
                                  last_status_code = c.status_code, last_error = c.error
             FROM (SELECT * FROM checks WHERE server_id = :server_id ORDER BY checked_at DESC LIMIT 1) c
             WHERE s.id = :server_id2'
        )->execute(['server_id' => $serverId, 'server_id2' => $serverId]);

        if ($outageStart !== null)
            $this->addPastIncident($userId, $serverId, $kind, $outageStart, $outageEnd, $settings);

        $count = $this->db->prepare('SELECT count(*) FROM checks WHERE server_id = :server_id');
        $count->execute(['server_id' => $serverId]);

        return sprintf('%-26s %s checks%s', $demo['name'], number_format((int) $count->fetchColumn()), $outageStart !== null ? ', 1 outage' : '');
    }

    /**
     * A check every $stepSeconds for 30 days: daily rhythm + noise + rare spikes; failures during the outage.
     */
    private function insertChecks(
        int $serverId,
        array $demo,
        string $kind,
        bool $isHttp,
        ?DateTimeImmutable $outageStart,
        ?DateTimeImmutable $outageEnd,
        int $stepSeconds,
    ): void {
        $emulate = $this->db->getAttribute(PDO::ATTR_EMULATE_PREPARES);
        $this->db->setAttribute(PDO::ATTR_EMULATE_PREPARES, true); ## ? Lets the query below reuse placeholders

        try {
            $this->db->prepare(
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
                     FROM generate_series(now() - interval '30 days', now() - make_interval(secs => :step),
                                          make_interval(secs => :step)) AS t
                 ) AS moments"
            )->execute([
                'server_id' => $serverId,
                'kind' => $kind,
                'base' => $demo['base'],
                'amplitude' => $demo['amplitude'],
                'noise' => $demo['noise'],
                'is_http' => $isHttp ? 'true' : 'false',
                'outage_start' => ($outageStart ?? new DateTimeImmutable('1970-01-01'))->format(DateTimeInterface::ATOM),
                'outage_end' => ($outageEnd ?? new DateTimeImmutable('1970-01-01'))->format(DateTimeInterface::ATOM),
                'step' => $stepSeconds,
            ]);
        } finally {
            $this->db->setAttribute(PDO::ATTR_EMULATE_PREPARES, $emulate);
        }
    }

    /**
     * The incident of a past outage, and the down / recovery emails sent for it.
     */
    private function addPastIncident(
        int $userId,
        int $serverId,
        string $kind,
        DateTimeImmutable $start,
        DateTimeImmutable $end,
        AlertSettings $settings,
    ): void {
        $incident = $this->db->prepare(
            "INSERT INTO incidents (server_id, started_at, resolved_at, close_reason, cause, status_code)
             VALUES (:server_id, :started_at, :resolved_at, 'recovered', :cause, :status_code)
             RETURNING id"
        );
        $incident->execute([
            'server_id' => $serverId,
            'started_at' => $start->format(DateTimeInterface::ATOM),
            'resolved_at' => $end->format(DateTimeInterface::ATOM),
            'cause' => $kind === 'timeout' ? 'Connection timeout' : 'HTTP 503',
            'status_code' => $kind === 'timeout' ? null : 503,
        ]);
        $incidentId = (int) $incident->fetchColumn();

        $saved = IncidentRepository::getInstance()->find($incidentId);
        $emails = AlertEmails::fromEnvironment();

        foreach ([
            'down' => [$emails->down($saved, $settings), $start->modify('+60 seconds')],
            'recovery' => [$emails->recovery($saved, $settings), $end->modify('+1 second')],
        ] as $emailKind => [$message, $sentAt]) {
            $this->db->prepare(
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
}
