<?php

declare(strict_types=1);

namespace Dictator\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use ResponseChart;
use Sparkline;

/**
 * The response-time charts drawn as SVG: the big chart on a server's page and the sparkline in tables.
 */
final class ChartsTest extends TestCase
{
    /**
     * @param list<?int> $averages
     * @return list<array{start: DateTimeImmutable, average: ?int}>
     */
    private static function series(array $averages): array
    {
        $start = new DateTimeImmutable('2026-12-13 00:00:00 UTC');

        return array_map(
            static fn (int $i, ?int $average): array => ['start' => $start->modify('+' . ($i * 5) . ' minutes'), 'average' => $average],
            array_keys($averages),
            $averages,
        );
    }

    public function testSparklineIsEmptyWithoutData(): void
    {
        self::assertSame('', Sparkline::path([]));
        self::assertSame('', Sparkline::path([null, null]));
    }

    public function testSparklineSpansTheWidthWithTheHighestValueAtTheTop(): void
    {
        $path = Sparkline::path([100, 300, 200]);

        // x from 0 to WIDTH; y: 3 (top padding) for the max, 25 (HEIGHT - padding) for the min
        self::assertSame('M0 25 L50 3 L100 14', $path);
    }

    public function testSparklineBreaksTheLineWhereDataIsMissing(): void
    {
        self::assertSame(2, substr_count(Sparkline::path([10, 20, null, 20, 10]), 'M'));
    }

    public function testChartWithoutDataHasNoLine(): void
    {
        $chart = ResponseChart::build(self::series([null, null, null]), '24h');

        self::assertFalse($chart['hasData']);
        self::assertSame('', $chart['linePath']);
        self::assertSame([], $chart['points']);
    }

    public function testChartPointsCarryTheirValueAndUtcLabel(): void
    {
        $chart = ResponseChart::build(self::series([120, null, 80]), '24h');

        self::assertTrue($chart['hasData']);
        self::assertCount(2, $chart['points']);
        self::assertSame(120, $chart['points'][0]['value']);
        self::assertSame('Dec 13 · 00:00 UTC', $chart['points'][0]['label']);
        self::assertSame(0.0, $chart['points'][0]['left']);
        self::assertSame(100.0, $chart['points'][1]['left']);
        // the gap splits the line into two pieces
        self::assertSame(2, substr_count($chart['linePath'], 'M'));
    }

    public function testChartYAxisStartsAtZeroAndCoversTheHighestValue(): void
    {
        $chart = ResponseChart::build(self::series([120, 340, 80]), '24h');

        $labels = array_map('intval', array_column($chart['yTicks'], 'label')); // numbers; the view adds " ms"
        self::assertSame(0, min($labels));
        self::assertGreaterThanOrEqual(340, max($labels));
        self::assertSame(0, max($labels) % 100, 'round numbers on the axis');
        foreach ($chart['points'] as $point)
            self::assertGreaterThanOrEqual(0.0, $point['top']); // nothing drawn above the chart
    }
}
