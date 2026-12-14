<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Translator.php';

/**
 * Turns a response-time series into what the chart template draws.
 *
 * The SVG uses a fixed coordinate space (WIDTH x HEIGHT) stretched to the container with
 * preserveAspectRatio="none"; axis labels are HTML positioned in percent, so text never stretches.
 */
final class ResponseChart
{
    public const WIDTH = 1000;
    public const HEIGHT = 240;

    /**
     * Range key => length, interval of one point, x-axis labels ('time' = "14:05", 'day' = "Dec 13").
     * Texts: chart.range.<key> (button) and chart.note.<key> (subtitle).
     */
    public const RANGES = [
        '24h' => ['seconds' => 86400, 'bucket' => 300, 'axis' => 'time'],
        '7d' => ['seconds' => 604800, 'bucket' => 3600, 'axis' => 'day'],
        '30d' => ['seconds' => 2592000, 'bucket' => 21600, 'axis' => 'day'],
    ];

    public const DEFAULT_RANGE = '24h';

    private const Y_INTERVALS = 4;
    private const X_LABELS = 7;

    /**
     * @param list<array{start: DateTimeImmutable, average: ?int}> $series oldest first
     * @return array{
     *     hasData: bool, linePath: string, areaPath: string,
     *     yTicks: list<array{label: string, top: float}>, xTicks: list<array{label: string, left: float}>,
     *     points: list<array{left: float, top: float, label: string, value: int}>,
     *     from: ?DateTimeImmutable, to: ?DateTimeImmutable
     * }
     */
    public static function build(array $series, string $range): array
    {
        $values = array_values(array_filter(array_column($series, 'average'), static fn (?int $v): bool => $v !== null));
        $yMax = self::niceMax($values === [] ? 0 : max($values));
        $count = count($series);
        $axis = self::RANGES[$range]['axis'];

        $x = static fn (int $index): float => $count > 1 ? $index / ($count - 1) * self::WIDTH : self::WIDTH / 2;
        $y = static fn (int $value): float => self::HEIGHT - $value / $yMax * self::HEIGHT;

        ## ? One line segment per run of points with data; an interval without data breaks the line
        $segments = [];
        $current = [];
        $points = [];

        foreach ($series as $index => $bucket) {
            if ($bucket['average'] === null) {
                if ($current !== [])
                    $segments[] = $current;
                $current = [];
                continue;
            }

            $current[] = [$x($index), $y($bucket['average'])];
            $points[] = [
                'left' => round($x($index) / self::WIDTH * 100, 3),
                'top' => round($y($bucket['average']) / self::HEIGHT * 100, 3),
                'label' => Translator::current()->date(self::utc($bucket['start']), 'chart_point') . ' UTC',
                'value' => $bucket['average'],
            ];
        }

        if ($current !== [])
            $segments[] = $current;

        $linePath = '';
        $areaPath = '';

        foreach ($segments as $segment) {
            if (count($segment) === 1) ## ? A lone point: draw a short flat line so it's visible
                $segment[] = [$segment[0][0] + 2, $segment[0][1]];

            $coordinates = array_map(static fn (array $p): string => round($p[0], 2) . ' ' . round($p[1], 2), $segment);
            $linePath .= 'M' . implode(' L', $coordinates) . ' ';

            $first = $segment[0][0];
            $last = $segment[count($segment) - 1][0];
            $areaPath .= 'M' . round($first, 2) . ' ' . self::HEIGHT . ' L' . implode(' L', $coordinates)
                . ' L' . round($last, 2) . ' ' . self::HEIGHT . ' Z ';
        }

        $yTicks = [];
        for ($i = self::Y_INTERVALS; $i >= 0; $i--) {
            $value = $yMax / self::Y_INTERVALS * $i;
            $yTicks[] = ['label' => (string) round($value), 'top' => round(100 - $value / $yMax * 100, 3)];
        }

        $xTicks = [];
        if ($count > 1) {
            for ($i = 0; $i < self::X_LABELS; $i++) {
                $index = (int) round($i * ($count - 1) / (self::X_LABELS - 1));
                $xTicks[] = [
                    'label' => $axis === 'time'
                        ? self::utc($series[$index]['start'])->format('H:i')
                        : Translator::current()->date(self::utc($series[$index]['start']), 'month_day'),
                    'left' => round($index / ($count - 1) * 100, 3),
                ];
            }
        }

        return [
            'hasData' => $values !== [],
            'linePath' => trim($linePath),
            'areaPath' => trim($areaPath),
            'yTicks' => $yTicks,
            'xTicks' => $xTicks,
            'points' => $points,
            'from' => $series[0]['start'] ?? null,
            'to' => $count > 0 ? new DateTimeImmutable() : null,
        ];
    }

    /**
     * A round top for the y axis so the 4 gridlines get round labels (0, 100, 200, ...).
     */
    private static function niceMax(int $max): int
    {
        if ($max <= 0)
            return 100;

        $rawStep = $max * 1.15 / self::Y_INTERVALS;
        $magnitude = 10 ** floor(log10($rawStep));

        foreach ([1, 2, 2.5, 5, 10] as $multiplier) {
            $step = $multiplier * $magnitude;

            if ($step >= $rawStep)
                return (int) max(self::Y_INTERVALS, ceil($step * self::Y_INTERVALS));
        }

        return (int) ceil($rawStep * self::Y_INTERVALS);
    }

    private static function utc(DateTimeImmutable $time): DateTimeImmutable
    {
        return $time->setTimezone(new DateTimeZone('UTC'));
    }
}
