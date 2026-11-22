<?php

declare(strict_types=1);

/**
 * Escapes a value for safe output in HTML (text and attribute values).
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}
