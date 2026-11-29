<?php

declare(strict_types=1);

/**
 * A tiny response-time line for the servers table: no axes, scaled to its own min and max.
 */
final class Sparkline
{
    public const WIDTH = 100;
    public const HEIGHT = 28;

    private const PADDING = 3; ## ? Keeps the stroke from being cut at the top and bottom

    /**
     * SVG path for the values (oldest first); null values are gaps. Empty string when there's no data.
     *
     * @param list<?int> $values
     */
    public static function path(array $values): string
    {
        $known = array_filter($values, static fn (?int $value): bool => $value !== null);

        if ($known === [])
            return '';

        $min = min($known);
        $max = max($known);
        $range = max(1, $max - $min);
        $count = count($values);
        $usable = self::HEIGHT - 2 * self::PADDING;

        $path = '';
        $drawing = false;

        foreach ($values as $index => $value) {
            if ($value === null) {
                $drawing = false;
                continue;
            }

            $x = $count > 1 ? $index / ($count - 1) * self::WIDTH : self::WIDTH / 2;
            $y = self::PADDING + $usable - ($value - $min) / $range * $usable;

            $path .= ($drawing ? ' L' : ' M') . round($x, 1) . ' ' . round($y, 1);
            $drawing = true;
        }

        return trim($path);
    }
}
