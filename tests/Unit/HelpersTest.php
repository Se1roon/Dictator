<?php

declare(strict_types=1);

namespace Dictator\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The view helpers in src/core/helpers.php.
 */
final class HelpersTest extends TestCase
{
    public function testEscapesHtmlForTextAndAttributes(): void
    {
        self::assertSame('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', e('<script>alert("x")</script>'));
        self::assertSame('it&#039;s &amp; more', e("it's & more"));
        self::assertSame('', e(null));
    }

    #[DataProvider('durations')]
    public function testFormatsDurations(int $seconds, string $expected): void
    {
        self::assertSame($expected, formatDuration($seconds));
    }

    public static function durations(): iterable
    {
        yield 'negative becomes 0' => [-5, '0s'];
        yield 'seconds' => [45, '45s'];
        yield 'whole minutes' => [120, '2m'];
        yield 'minutes and seconds' => [518, '8m 38s'];
        yield 'hours and minutes' => [7500, '2h 5m'];
        yield 'days and hours' => [3 * 86400 + 4 * 3600, '3d 4h'];
        yield 'whole days' => [86400, '1d'];
    }

    #[DataProvider('percents')]
    public function testFormatsPercentsRoundedDown(?float $percent, string $expected): void
    {
        self::assertSame($expected, formatPercent($percent));
    }

    public static function percents(): iterable
    {
        yield 'no data' => [null, '—'];
        yield 'all up' => [100.0, '100%'];
        yield 'almost all up is not 100%' => [99.999, '99.99%'];
        yield 'two decimals' => [99.984, '99.98%'];
        yield 'zero' => [0.0, '0.00%'];
    }

    #[DataProvider('ages')]
    public function testDescribesHowLongAgo(int $secondsAgo, string $expected): void
    {
        $now = new DateTimeImmutable('2026-12-13 12:00:00 UTC');

        self::assertSame($expected, timeAgo($now->modify("-{$secondsAgo} seconds"), $now));
    }

    public static function ages(): iterable
    {
        yield [0, 'just now'];
        yield [30, '30s ago'];
        yield [300, '5m ago'];
        yield [7200, '2h ago'];
        yield [3 * 86400, '3d ago'];
    }

    public function testATimeInTheFutureCountsAsJustNow(): void
    {
        $now = new DateTimeImmutable('2026-12-13 12:00:00 UTC');

        self::assertSame('just now', timeAgo($now->modify('+1 hour'), $now));
    }

    public function testShowsTheDateOnlyWhenItIsNotToday(): void
    {
        $now = new DateTimeImmutable('2026-12-13 15:00:00 UTC');

        self::assertSame('10:18 UTC', formatUtcTime(new DateTimeImmutable('2026-12-13 10:18:00 UTC'), $now));
        self::assertSame('Oct 23, 10:18 UTC', formatUtcTime(new DateTimeImmutable('2026-10-23 10:18:00 UTC'), $now));
        // 11:30 in Warsaw is 10:30 UTC
        self::assertSame('10:30 UTC', formatUtcTime(new DateTimeImmutable('2026-12-13 11:30:00', new \DateTimeZone('Europe/Warsaw')), $now));
    }

    public function testDescribesACheckOutcome(): void
    {
        self::assertSame('HTTP 200', checkOutcome(null, 200));
        self::assertSame('Connected', checkOutcome(null, null));
        self::assertSame('Connection timeout', checkOutcome('Connection timeout', null));
    }

    public function testNamesCommonHttpErrors(): void
    {
        self::assertSame('Service unavailable', httpStatusText(503));
        self::assertSame('Method not allowed', httpStatusText(405));
        self::assertNull(httpStatusText(299));
    }

    #[DataProvider('names')]
    public function testMakesAvatarInitials(string $name, string $expected): void
    {
        self::assertSame($expected, initials($name));
    }

    public static function names(): iterable
    {
        yield 'first and last name' => ['Jamie Lee', 'JL'];
        yield 'one name' => ['Cher', 'C'];
        yield 'first and last of three' => ['Jan Maria Kowalski', 'JK'];
        yield 'lowercase and extra spaces' => ['  jan   kowalski ', 'JK'];
        yield 'Polish letters' => ['łukasz Żak', 'ŁŻ'];
        yield 'empty' => ['   ', '?'];
    }

    public function testAvatarAddressChangesWithEveryPicture(): void
    {
        self::assertNull(avatarUrl(7, null));
        self::assertSame('/avatars/7?v=0123abcd', avatarUrl(7, '0123abcd' . str_repeat('f', 24) . '.webp'));
        self::assertNotSame(
            avatarUrl(7, str_repeat('a', 32) . '.webp'),
            avatarUrl(7, str_repeat('b', 32) . '.webp'),
        );
    }

    public function testWritesValidationMessagesAsEscapedDataAttributes(): void
    {
        self::assertSame(
            ' data-error-required="Enter it." data-error-too-short="At least &quot;12&quot; &lt;chars&gt;"',
            errorMessages(['required' => 'Enter it.', 'too_short' => 'At least "12" <chars>']),
        );
        self::assertSame('', errorMessages([]));
    }
}
