<?php

declare(strict_types=1);

require_once __DIR__ . '/Translator.php';

/**
 * Escapes a value for safe output in HTML (text and attribute values).
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * A text in the current language (lang/<locale>.php), with {placeholders} filled in.
 *
 * @param array<string, string|int|float> $params
 */
function t(string $key, array $params = []): string
{
    return Translator::current()->get($key, $params);
}

/**
 * A text that depends on a number, in the current language: tn('servers.count', 3) -> "3 servers".
 *
 * @param array<string, string|int|float> $params
 */
function tn(string $key, int $count, array $params = []): string
{
    return Translator::current()->plural($key, $count, $params);
}

/**
 * Short relative time: "just now", "30s ago", "5m ago", "2h ago", "3d ago".
 */
function timeAgo(DateTimeInterface $time, ?DateTimeInterface $now = null): string
{
    $seconds = max(0, ($now ?? new DateTimeImmutable())->getTimestamp() - $time->getTimestamp());

    return match (true) {
        $seconds < 5 => t('time.just_now'),
        $seconds < 60 => t('time.seconds_ago', ['n' => $seconds]),
        $seconds < 3600 => t('time.minutes_ago', ['n' => intdiv($seconds, 60)]),
        $seconds < 86400 => t('time.hours_ago', ['n' => intdiv($seconds, 3600)]),
        default => t('time.days_ago', ['n' => intdiv($seconds, 86400)]),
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
        : Translator::current()->date($time, 'month_day_time') . ' UTC';
}

/**
 * A date in the current language: formatDate($d) -> "Dec 13, 2026" / "13 gru 2026".
 * $format is one of the keys under "date.format." in the language files.
 */
function formatDate(DateTimeInterface $time, string $format = 'date'): string
{
    return Translator::current()->date($time, $format);
}

/**
 * Compact duration: "45s", "8m 38s", "2h 5m", "3d 4h".
 */
function formatDuration(int $seconds): string
{
    $seconds = max(0, $seconds);

    [$big, $bigUnit, $small, $smallUnit] = match (true) {
        $seconds < 60 => [$seconds, 's', 0, ''],
        $seconds < 3600 => [intdiv($seconds, 60), 'm', $seconds % 60, 's'],
        $seconds < 86400 => [intdiv($seconds, 3600), 'h', intdiv($seconds % 3600, 60), 'm'],
        default => [intdiv($seconds, 86400), 'd', intdiv($seconds % 86400, 3600), 'h'],
    };

    $text = t('duration.' . $bigUnit, ['n' => $big]);

    return $small > 0 ? $text . ' ' . t('duration.' . $smallUnit, ['n' => $small]) : $text;
}

/**
 * "99.98%", "100%", or "—" without data. Rounded down, so 99.999% doesn't show as 100%.
 * Uses the current language's decimal separator ("99,98%" in Polish).
 */
function formatPercent(?float $percent): string
{
    if ($percent === null)
        return '—';

    if ($percent >= 100)
        return '100%';

    return Translator::current()->number(floor($percent * 100) / 100, 2) . '%';
}

/**
 * What a check found, in a few words: "HTTP 200", "Connected" (TCP), or the error ("Connection timeout").
 */
function checkOutcome(?string $error, ?int $statusCode): string
{
    if ($error !== null)
        return checkError($error);

    return $statusCode !== null ? 'HTTP ' . $statusCode : t('checks.connected');
}

/**
 * A check error in the current language. The worker stores errors in English ("Connection timeout");
 * known ones are translated when shown, anything else (e.g. a server's own message) is shown as is.
 */
function checkError(string $error): string
{
    $key = 'checks.error.' . strtolower((string) preg_replace('/[^A-Za-z]+/', '_', $error));

    if (Translator::current()->has($key))
        return t($key);

    if (str_starts_with($error, 'Check failed: '))
        return t('checks.error.failed_with', ['details' => substr($error, strlen('Check failed: '))]);

    return $error;
}

/**
 * Short description of common HTTP error statuses: 503 -> "Service unavailable". Null if unknown.
 */
function httpStatusText(int $statusCode): ?string
{
    $key = 'http.' . $statusCode;

    return Translator::current()->has($key) ? t($key) : null;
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

/**
 * Address of a user's profile picture, or null without one. The file name is random and new for
 * every upload, so it doubles as a version: a new picture gets a new address and old copies
 * in the browser's cache are never shown again.
 */
function avatarUrl(int $userId, ?string $avatar): ?string
{
    if ($avatar === null)
        return null;

    return '/avatars/' . $userId . '?v=' . substr($avatar, 0, 8);
}

/**
 * The messages client-side validation shows for a field (public/scripts/modules/validation.js),
 * as data-error-<problem> attributes. Use the same texts as the server's own checks, so both
 * say the same thing:
 *   errorMessages(['required' => t('auth.register.email_required'), 'invalid' => t('auth.register.email_invalid')])
 *   -> ' data-error-required="Enter your email." data-error-invalid="Enter a valid email address."'
 *
 * @param array<string, string> $messages problem code (required, invalid, too_short, ...) => message
 */
function errorMessages(array $messages): string
{
    $attributes = '';

    foreach ($messages as $problem => $message)
        $attributes .= ' data-error-' . str_replace('_', '-', $problem) . '="' . e($message) . '"';

    return $attributes;
}
