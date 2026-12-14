<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/helpers.php';

/**
 * One outage of one server, with the server's name and endpoint for display.
 */
final readonly class Incident
{
    public function __construct(
        public int $id,
        public int $serverId,
        public string $serverName,
        public string $serverEndpoint,
        public string $serverProtocol,
        public DateTimeImmutable $startedAt,
        public ?DateTimeImmutable $resolvedAt,
        public ?string $closeReason,
        public string $cause,
        public ?int $statusCode,
    ) {}

    /**
     * Builds an Incident from an incidents row joined with servers (server_name, server_endpoint, server_protocol).
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            serverId: (int) $row['server_id'],
            serverName: $row['server_name'],
            serverEndpoint: $row['server_endpoint'],
            serverProtocol: $row['server_protocol'],
            startedAt: new DateTimeImmutable($row['started_at']),
            resolvedAt: $row['resolved_at'] !== null ? new DateTimeImmutable($row['resolved_at']) : null,
            closeReason: $row['close_reason'],
            cause: $row['cause'],
            statusCode: $row['status_code'] !== null ? (int) $row['status_code'] : null,
        );
    }

    public function isOngoing(): bool
    {
        return $this->resolvedAt === null;
    }

    /**
     * Seconds from start to resolution, or until now while ongoing.
     */
    public function durationSeconds(?DateTimeImmutable $now = null): int
    {
        $end = $this->resolvedAt ?? $now ?? new DateTimeImmutable();

        return max(0, $end->getTimestamp() - $this->startedAt->getTimestamp());
    }

    /**
     * "HTTP 503 · Service unavailable", or the cause as is ("Connection timeout").
     */
    public function title(): string
    {
        $reason = $this->statusCode !== null ? httpStatusText($this->statusCode) : null;
        $cause = checkError($this->cause); ## ? Stored in English by the worker, shown in the current language

        return $reason !== null ? $cause . ' · ' . $reason : $cause;
    }

    /**
     * Endpoint without the scheme, as shown in lists.
     */
    public function shortEndpoint(): string
    {
        return $this->serverProtocol === 'tcp'
            ? $this->serverEndpoint
            : (string) preg_replace('~^https?://~i', '', $this->serverEndpoint);
    }

    /**
     * Why it ended: "Resolved" when the server recovered, otherwise why monitoring stopped tracking it.
     */
    public function closeLabel(): string
    {
        return match ($this->closeReason) {
            'paused' => t('incidents.closed.paused'),
            'endpoint_changed' => t('incidents.closed.endpoint_changed'),
            default => t('incidents.closed.resolved'),
        };
    }
}
