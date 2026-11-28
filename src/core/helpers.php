<?php

declare(strict_types=1);

/**
 * Escapes a value for safe output in HTML (text and attribute values).
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Short relative time: "just now", "30s ago", "5m ago", "2h ago", "3d ago".
 */
function timeAgo(DateTimeInterface $time, ?DateTimeInterface $now = null): string
{
    $seconds = max(0, ($now ?? new DateTimeImmutable())->getTimestamp() - $time->getTimestamp());

    return match (true) {
        $seconds < 5 => 'just now',
        $seconds < 60 => $seconds . 's ago',
        $seconds < 3600 => intdiv($seconds, 60) . 'm ago',
        $seconds < 86400 => intdiv($seconds, 3600) . 'h ago',
        default => intdiv($seconds, 86400) . 'd ago',
    };
}

/**
 * A time in UTC, with the date only when it isn't today: "10:18 UTC" or "Oct 23, 10:18 UTC".
 */
function formatUtcTime(DateTimeInterface $time, ?DateTimeInterface $now = null): string
{
    $utc = new DateTimeZone('UTC');
    $time = DateTimeImmutable::createFromInterface($time)->setTimezone($utc);
    $today = DateTimeImmutable::createFromInterface($now ?? new DateTimeImmutable())->setTimezone($utc);

    return $time->format('Y-m-d') === $today->format('Y-m-d')
        ? $time->format('H:i') . ' UTC'
        : $time->format('M j, H:i') . ' UTC';
}

/**
 * Compact duration: "45s", "8m 38s", "2h 5m", "3d 4h".
 */
function formatDuration(int $seconds): string
{
    $seconds = max(0, $seconds);

    return match (true) {
        $seconds < 60 => $seconds . 's',
        $seconds < 3600 => intdiv($seconds, 60) . 'm' . ($seconds % 60 > 0 ? ' ' . $seconds % 60 . 's' : ''),
        $seconds < 86400 => intdiv($seconds, 3600) . 'h' . (intdiv($seconds % 3600, 60) > 0 ? ' ' . intdiv($seconds % 3600, 60) . 'm' : ''),
        default => intdiv($seconds, 86400) . 'd' . (intdiv($seconds % 86400, 3600) > 0 ? ' ' . intdiv($seconds % 86400, 3600) . 'h' : ''),
    };
}

/**
 * "99.98%", "100%", or "—" without data. Rounded down, so 99.999% doesn't show as 100%.
 */
function formatPercent(?float $percent): string
{
    if ($percent === null)
        return '—';

    if ($percent >= 100)
        return '100%';

    return number_format(floor($percent * 100) / 100, 2) . '%';
}

/**
 * What a check found, in a few words: "HTTP 200", "Connected" (TCP), or the error ("Connection timeout").
 */
function checkOutcome(?string $error, ?int $statusCode): string
{
    return $error ?? ($statusCode !== null ? 'HTTP ' . $statusCode : 'Connected');
}

/**
 * Short description of common HTTP error statuses: 503 -> "Service unavailable". Null if unknown.
 */
function httpStatusText(int $statusCode): ?string
{
    return [
        400 => 'Bad request',
        401 => 'Unauthorized',
        403 => 'Forbidden',
        404 => 'Not found',
        405 => 'Method not allowed',
        408 => 'Request timeout',
        410 => 'Gone',
        429 => 'Too many requests',
        500 => 'Internal server error',
        501 => 'Not implemented',
        502 => 'Bad gateway',
        503 => 'Service unavailable',
        504 => 'Gateway timeout',
    ][$statusCode] ?? null;
}

/**
 * Up to two capital letters for an avatar: "Jamie Lee" -> "JL", "Cher" -> "C".
 */
function initials(string $name): string
{
    $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

    if ($words === [])
        return '?';

    $first = mb_substr($words[0], 0, 1);
    $last = count($words) > 1 ? mb_substr($words[count($words) - 1], 0, 1) : '';

    return mb_strtoupper($first . $last);
}
