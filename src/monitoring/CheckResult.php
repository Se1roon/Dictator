<?php

declare(strict_types=1);

/**
 * Outcome of one check of one server.
 */
final readonly class CheckResult
{
    private function __construct(
        public bool $isUp,
        public ?int $responseMs,  ## ? null when nothing answered (timeout, refused, ...)
        public ?int $statusCode,  ## ? HTTP status; null for TCP or without a response
        public ?string $error,    ## ? why it failed, e.g. "Connection timeout", "HTTP 503"
    ) {}

    public static function up(int $responseMs, ?int $statusCode = null): self
    {
        return new self(true, $responseMs, $statusCode, null);
    }

    public static function down(string $error, ?int $responseMs = null, ?int $statusCode = null): self
    {
        return new self(false, $responseMs, $statusCode, mb_substr($error, 0, 255));
    }
}
