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
