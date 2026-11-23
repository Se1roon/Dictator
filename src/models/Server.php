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
        );
    }

    public function isPaused(): bool
    {
        return $this->pausedAt !== null;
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
     * Endpoint without the scheme, as in the servers table: "api.acme.io/health".
     */
    public function shortEndpoint(): string
    {
        return $this->isHttp() ? (string) preg_replace('~^https?://~i', '', $this->endpoint) : $this->endpoint;
    }
}
