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
