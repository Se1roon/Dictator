<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/helpers.php';

final readonly class Server
{
    /** Protocol value => label */
    public const PROTOCOLS = [
        'https' => 'HTTPS',
        'http' => 'HTTP',
        'tcp' => 'TCP',
    ];

    /** Check intervals offered, in seconds (labels: intervalLabelFor()) */
    public const INTERVALS = [30, 60, 300, 600, 1800];

    public const DEFAULT_INTERVAL = 60;

    public function __construct(
        public int $id,
        public int $userId,
        public string $name,
        public string $protocol,
        public string $endpoint,
        public int $checkIntervalSeconds,
        public int $timeoutSeconds,
        public bool $alertsEnabled,
        public ?DateTimeImmutable $pausedAt,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $updatedAt,
        public string $status,              ## ? pending, up or down (see Monitor for when it changes)
        public int $consecutiveFailures,
        public ?DateTimeImmutable $lastCheckedAt,
        public ?int $lastResponseMs,
        public ?int $lastStatusCode,
        public ?string $lastError,
    ) {}

    /**
     * Builds a Server from a row of the servers table.
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            userId: (int) $row['user_id'],
            name: $row['name'],
            protocol: $row['protocol'],
            endpoint: $row['endpoint'],
            checkIntervalSeconds: (int) $row['check_interval_seconds'],
            timeoutSeconds: (int) $row['timeout_seconds'],
            alertsEnabled: (bool) $row['alerts_enabled'],
            pausedAt: $row['paused_at'] !== null ? new DateTimeImmutable($row['paused_at']) : null,
            createdAt: new DateTimeImmutable($row['created_at']),
            updatedAt: new DateTimeImmutable($row['updated_at']),
            status: $row['status'],
            consecutiveFailures: (int) $row['consecutive_failures'],
            lastCheckedAt: $row['last_checked_at'] !== null ? new DateTimeImmutable($row['last_checked_at']) : null,
            lastResponseMs: $row['last_response_ms'] !== null ? (int) $row['last_response_ms'] : null,
            lastStatusCode: $row['last_status_code'] !== null ? (int) $row['last_status_code'] : null,
            lastError: $row['last_error'],
        );
    }

    public function isPaused(): bool
    {
        return $this->pausedAt !== null;
    }

    /**
     * What the status badge shows: paused, pending, up or down.
     */
    public function displayStatus(): string
    {
        return $this->isPaused() ? 'paused' : $this->status;
    }

    /**
     * Text of the status badge: "Up", or "Operational" where there's room for it (the server page).
     */
    public function statusLabel(bool $long = false): string
    {
        $status = $this->displayStatus();

        return $status === 'up' && $long ? t('servers.status.operational') : t('servers.status.' . $status);
    }

    /**
     * "Last check 2 min ago · 200 OK", or "Not checked yet".
     */
    public function lastCheckSummary(): string
    {
        if ($this->lastCheckedAt === null)
            return t('servers.page.not_checked');

        return t('servers.page.last_check', [
            'ago' => timeAgo($this->lastCheckedAt),
            'outcome' => checkOutcome($this->lastError, $this->lastStatusCode),
        ]);
    }

    /**
     * The latest response time ("182 ms"), or what went wrong when the latest check failed.
     */
    public function lastResponseText(): string
    {
        if ($this->lastCheckFailed())
            return checkError($this->lastError);

        return $this->lastResponseMs !== null ? $this->lastResponseMs . ' ms' : '—';
    }

    /**
     * Did the most recent check fail? (The status only turns "down" after several failures in a row.)
     */
    public function lastCheckFailed(): bool
    {
        return $this->lastCheckedAt !== null && $this->lastError !== null;
    }

    public function isHttp(): bool
    {
        return $this->protocol === 'http' || $this->protocol === 'https';
    }

    public function protocolLabel(): string
    {
        return self::PROTOCOLS[$this->protocol] ?? strtoupper($this->protocol);
    }

    public function intervalLabel(): string
    {
        return self::intervalLabelFor($this->checkIntervalSeconds);
    }

    /**
     * "Every 60 seconds", "Every 5 minutes" (in the request's language).
     */
    public static function intervalLabelFor(int $seconds): string
    {
        return self::inMinutes($seconds)
            ? tn('servers.interval.minutes', intdiv($seconds, 60))
            : tn('servers.interval.seconds', $seconds);
    }

    /**
     * "60-second interval", "5-minute interval": a short note next to the check history.
     */
    public function intervalNote(): string
    {
        $seconds = $this->checkIntervalSeconds;

        return self::inMinutes($seconds)
            ? tn('servers.interval_note.minutes', intdiv($seconds, 60))
            : tn('servers.interval_note.seconds', $seconds);
    }

    private static function inMinutes(int $seconds): bool
    {
        return $seconds >= 300 && $seconds % 60 === 0;
    }

    /**
     * Endpoint without the scheme, as in the servers table: "api.acme.io/health".
     */
    public function shortEndpoint(): string
    {
        return $this->isHttp() ? (string) preg_replace('~^https?://~i', '', $this->endpoint) : $this->endpoint;
    }
}
