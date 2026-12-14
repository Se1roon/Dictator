<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/repositories/ServerRepository.php';
require_once dirname(__DIR__) . '/repositories/CheckRepository.php';
require_once dirname(__DIR__) . '/repositories/IncidentRepository.php';
require_once dirname(__DIR__) . '/repositories/AlertSettingsRepository.php';
require_once dirname(__DIR__) . '/repositories/NotificationRepository.php';
require_once dirname(__DIR__) . '/mail/SmtpMailer.php';
require_once dirname(__DIR__) . '/mail/AlertEmails.php';
require_once __DIR__ . '/Checker.php';

/**
 * The check worker's main loop (run by bin/worker.php).
 *
 * Every second it takes the servers whose check is due and starts their checks. Checks run in
 * parallel with curl_multi; each result is saved as soon as it arrives, so one slow server doesn't
 * hold up the others. Once an hour, checks older than KEEP_CHECKS_DAYS are deleted.
 *
 * When a server goes down an incident is opened (starting at its first failed check); when it comes
 * back up the incident is closed. If the server has email alerts on, a down / recovery email is
 * queued in the same transaction, and sent (with retries) by deliverDueEmails().
 */
final class Monitor
{
    public const KEEP_CHECKS_DAYS = 90;

    private const MAX_CONCURRENT_CHECKS = 50;
    private const EMAILS_PER_ROUND = 10;
    private const TICK_SECONDS = 1.0;
    private const CLEANUP_EVERY_SECONDS = 3600.0;

    private readonly CurlMultiHandle $multi;

    /** @var array<int, array{server: Server, handle: CurlHandle}> running checks by spl_object_id(handle) */
    private array $running = [];

    /**
     * @param Closure(string): void $log
     */
    public function __construct(
        private readonly PDO $db,
        private readonly ServerRepository $servers,
        private readonly CheckRepository $checks,
        private readonly IncidentRepository $incidents,
        private readonly AlertSettingsRepository $alertSettings,
        private readonly NotificationRepository $notifications,
        private readonly SmtpMailer $mailer,
        private readonly AlertEmails $emails,
        private readonly Closure $log,
    ) {
        $this->multi = curl_multi_init();
    }

    public function run(): never
    {
        $nextTickAt = 0.0;
        $nextCleanupAt = 0.0;

        while (true) {
            $now = microtime(true);

            if ($now >= $nextCleanupAt) {
                $this->deleteOldChecks();
                $nextCleanupAt = $now + self::CLEANUP_EVERY_SECONDS;
            }

            if ($now >= $nextTickAt) {
                $this->startDueChecks();
                $this->deliverDueEmails();
                $nextTickAt = $now + self::TICK_SECONDS;
            }

            $this->collectFinishedChecks();
            $this->waitUntil($nextTickAt);
        }
    }

    private function startDueChecks(): void
    {
        $freeSlots = self::MAX_CONCURRENT_CHECKS - count($this->running);

        if ($freeSlots <= 0)
            return;

        foreach ($this->servers->claimDue($freeSlots) as $server) {
            $handle = Checker::createHandle($server);
            curl_multi_add_handle($this->multi, $handle);
            $this->running[spl_object_id($handle)] = ['server' => $server, 'handle' => $handle];
        }
    }

    private function collectFinishedChecks(): void
    {
        do {
            $status = curl_multi_exec($this->multi, $stillRunning);
        } while ($status === CURLM_CALL_MULTI_PERFORM);

        while (($info = curl_multi_info_read($this->multi)) !== false) {
            $handle = $info['handle'];
            $key = spl_object_id($handle);
            $server = $this->running[$key]['server'];

            $result = Checker::result($server, $handle, $info['result']);

            curl_multi_remove_handle($this->multi, $handle);
            unset($this->running[$key]);

            $this->save($server, $result);
        }
    }

    /**
     * Saves the check, the server's new status, any incident change and its email together,
     * and logs status changes.
     */
    private function save(Server $server, CheckResult $result): void
    {
        $this->db->beginTransaction();

        try {
            $change = $this->servers->applyCheckResult($server, $result);

            if ($change !== null) { ## ? null: deleted, paused or changed while being checked
                $this->checks->insert($server->id, $result);
                $this->updateIncident($server, $result, $change);
            }

            $this->db->commit();
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }

        if ($change !== null && $change['previous'] !== $change['current']) {
            ($this->log)(sprintf(
                'Server #%d "%s" is now %s (was %s)%s',
                $server->id,
                $server->name,
                strtoupper($change['current']),
                $change['previous'],
                $result->error !== null ? ': ' . $result->error : '',
            ));
        }
    }

    /**
     * @param array{previous: string, current: string, failingSince: ?DateTimeImmutable} $change
     */
    private function updateIncident(Server $server, CheckResult $result, array $change): void
    {
        if ($change['current'] === 'down' && $change['previous'] !== 'down') {
            $incidentId = $this->incidents->open(
                $server->id,
                $change['failingSince'] ?? new DateTimeImmutable(),
                $result->error ?? 'Check failed',
                $result->statusCode,
            );

            if ($incidentId !== null)
                $this->queueEmail($server, $incidentId, 'down');
        } elseif ($change['current'] === 'up' && $change['previous'] === 'down') {
            $incidentId = $this->incidents->close($server->id, 'recovered');

            if ($incidentId !== null)
                $this->queueEmail($server, $incidentId, 'recovery');
        }
    }

    /**
     * Queues a down / recovery email if the server has alerts on and the owner wants this kind.
     */
    private function queueEmail(Server $server, int $incidentId, string $kind): void
    {
        if (!$server->alertsEnabled)
            return;

        $settings = $this->alertSettings->forUser($server->userId);

        if (($kind === 'down' && !$settings->notifyDown) || ($kind === 'recovery' && !$settings->notifyRecovery))
            return;

        $incident = $this->incidents->find($incidentId);

        if ($incident === null)
            return;

        $email = $kind === 'down' ? $this->emails->down($incident, $settings) : $this->emails->recovery($incident, $settings);

        $this->notifications->enqueue(
            $server->userId,
            $incidentId,
            $kind,
            $settings->recipientEmail,
            $email['subject'],
            $email['body'],
        );
    }

    /**
     * Sends queued emails. A failed send is retried later (see NotificationRepository).
     */
    private function deliverDueEmails(): void
    {
        foreach ($this->notifications->claimDue(self::EMAILS_PER_ROUND) as $notification) {
            try {
                $this->mailer->send($notification->recipient, $notification->subject, $notification->body);
                $this->notifications->markSent($notification->id);

                ($this->log)(sprintf('Sent %s email #%d to %s', $notification->kind, $notification->id, $notification->recipient));
            } catch (MailException $exception) {
                $gaveUp = $this->notifications->markFailed($notification, $exception->getMessage());

                ($this->log)(sprintf(
                    'Email #%d to %s failed (attempt %d): %s%s',
                    $notification->id,
                    $notification->recipient,
                    $notification->attempts,
                    $exception->getMessage(),
                    $gaveUp ? ' - giving up' : ' - will retry',
                ));
            }
        }
    }

    private function deleteOldChecks(): void
    {
        $deleted = $this->checks->deleteOlderThan(self::KEEP_CHECKS_DAYS);

        if ($deleted > 0)
            ($this->log)('Deleted ' . $deleted . ' checks older than ' . self::KEEP_CHECKS_DAYS . ' days');
    }

    /**
     * Sleeps until $time, waking early whenever a running check has something to do.
     */
    private function waitUntil(float $time): void
    {
        $seconds = max(0.01, $time - microtime(true));

        if ($this->running === []) {
            usleep((int) ($seconds * 1_000_000));
            return;
        }

        if (curl_multi_select($this->multi, min($seconds, 1.0)) === -1)
            usleep(10_000); ## ? select isn't possible right now; avoid a busy loop
    }
}
