<?php

declare(strict_types=1);

final readonly class Server
{
    /** Protocol value => label */
    public const PROTOCOLS = [
        'https' => 'HTTPS',
        'http' => 'HTTP',
        'tcp' => 'TCP',
    ];

    /** Check interval in seconds => label */
    public const INTERVALS = [
        30 => 'Every 30 seconds',
        60 => 'Every 60 seconds',
        300 => 'Every 5 minutes',
        600 => 'Every 10 minutes',
        1800 => 'Every 30 minutes',
    ];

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
        return self::INTERVALS[$this->checkIntervalSeconds] ?? 'Every ' . $this->checkIntervalSeconds . ' seconds';
    }

    /**
     * "60-second", "5-minute": for phrases like "60-second interval".
     */
    public function intervalAdjective(): string
    {
        $seconds = $this->checkIntervalSeconds;

        return $seconds % 60 === 0 && $seconds >= 300 ? ($seconds / 60) . '-minute' : $seconds . '-second';
    }

    /**
     * Endpoint without the scheme, as in the servers table: "api.acme.io/health".
     */
    public function shortEndpoint(): string
    {
        return $this->isHttp() ? (string) preg_replace('~^https?://~i', '', $this->endpoint) : $this->endpoint;
    }
}
