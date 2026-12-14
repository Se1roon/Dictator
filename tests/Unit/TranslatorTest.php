<?php

declare(strict_types=1);

namespace Dictator\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Translator;

final class TranslatorTest extends TestCase
{
    protected function tearDown(): void
    {
        Translator::setCurrent('en'); // tests that switch language must not leak into others
    }

    public function testLooksUpTextsByKeyInEachLanguage(): void
    {
        self::assertSame('Sign in', Translator::for('en')->get('auth.topbar.sign_in'));
        self::assertSame('Zaloguj się', Translator::for('pl')->get('auth.topbar.sign_in'));
    }

    public function testFillsInPlaceholders(): void
    {
        self::assertSame('“Billing API” was deleted.', Translator::for('en')->get('servers.flash.deleted', ['name' => 'Billing API']));
        self::assertSame('Usunięto „Billing API”.', Translator::for('pl')->get('servers.flash.deleted', ['name' => 'Billing API']));
    }

    public function testPlaceholderValuesAreNotFilledInAgain(): void
    {
        // A value that looks like a placeholder stays as typed (no double replacement)
        self::assertSame('“{email}” was added.', Translator::for('en')->get('servers.flash.added', ['name' => '{email}', 'email' => 'x']));
    }

    public function testAMissingKeyShowsTheKey(): void
    {
        self::assertSame('no.such.key', Translator::for('pl')->get('no.such.key'));
        self::assertFalse(Translator::for('pl')->has('no.such.key'));
    }

    public function testAnUnknownLanguageFallsBackToEnglish(): void
    {
        self::assertSame('en', Translator::for('de')->locale());
        self::assertFalse(Translator::isSupported('de'));
    }

    #[DataProvider('englishPlurals')]
    public function testEnglishPlurals(int $count, string $expected): void
    {
        self::assertSame($expected, Translator::for('en')->plural('servers.count', $count));
    }

    public static function englishPlurals(): iterable
    {
        yield [0, '0 servers'];
        yield [1, '1 server'];
        yield [2, '2 servers'];
        yield [21, '21 servers'];
    }

    #[DataProvider('polishPlurals')]
    public function testPolishPluralsFollowTheEndingOfTheNumber(int $count, string $expected): void
    {
        self::assertSame($expected, Translator::for('pl')->plural('servers.count', $count));
    }

    public static function polishPlurals(): iterable
    {
        yield 'one' => [1, '1 serwer'];
        yield 'two to four' => [2, '2 serwery'];
        yield 'four' => [4, '4 serwery'];
        yield 'five and up' => [5, '5 serwerów'];
        yield 'zero' => [0, '0 serwerów'];
        yield 'teens are "many"' => [12, '12 serwerów'];
        yield 'fourteen' => [14, '14 serwerów'];
        yield 'twenty-two is "few"' => [22, '22 serwery'];
        yield 'one hundred and twelve' => [112, '112 serwerów'];
        yield 'one hundred and twenty-three' => [123, '123 serwery'];
        yield 'twenty-one is "many"' => [21, '21 serwerów'];
    }

    public function testDatesUseTheLanguagesOrderAndMonthNames(): void
    {
        $date = new DateTimeImmutable('2026-12-13 10:18:00 UTC');

        self::assertSame('Dec 13, 2026', Translator::for('en')->date($date, 'date'));
        self::assertSame('13 gru 2026', Translator::for('pl')->date($date, 'date'));
        self::assertSame('Dec 13, 10:18', Translator::for('en')->date($date, 'month_day_time'));
        self::assertSame('13 gru, 10:18', Translator::for('pl')->date($date, 'month_day_time'));
    }

    public function testNumbersUseTheLanguagesSeparators(): void
    {
        self::assertSame('1,234.50', Translator::for('en')->number(1234.5, 2));
        self::assertSame("1\u{00A0}234,50", Translator::for('pl')->number(1234.5, 2));
    }

    public function testTheHelpersFollowTheCurrentLanguage(): void
    {
        Translator::setCurrent('pl');

        self::assertSame('Wyloguj się', t('nav.sign_out'));
        self::assertSame('3 sprawdzenia', tn('servers.checks.count', 3));
        self::assertSame('8 min 38 s', formatDuration(518));
        self::assertSame('99,98%', formatPercent(99.984));
        self::assertSame('5 min temu', timeAgo(new DateTimeImmutable('-300 seconds')));
        self::assertSame('Usługa niedostępna', httpStatusText(503));
    }

    public function testCheckErrorsStoredInEnglishAreShownInTheCurrentLanguage(): void
    {
        Translator::setCurrent('pl');

        self::assertSame('Przekroczono czas połączenia', checkError('Connection timeout'));
        self::assertSame('Sprawdzenie nie powiodło się: SSL bad', checkError('Check failed: SSL bad'));
        self::assertSame('Something new', checkError('Something new'), 'unknown errors are shown as they are');
        self::assertSame('HTTP 503', checkOutcome(null, 503));
        self::assertSame('Połączono', checkOutcome(null, null));
    }

    public function testWithLocaleSwitchesForOneBlockAndRestoresTheLanguage(): void
    {
        Translator::setCurrent('en');

        $inside = Translator::withLocale('pl', static fn (): string => t('nav.sign_out'));

        self::assertSame('Wyloguj się', $inside);
        self::assertSame('Sign out', t('nav.sign_out'));
    }

    public function testWithLocaleRestoresTheLanguageEvenAfterAnError(): void
    {
        Translator::setCurrent('en');

        try {
            Translator::withLocale('pl', static fn () => throw new \RuntimeException('boom'));
        } catch (\RuntimeException) {
        }

        self::assertSame('en', Translator::current()->locale());
    }
}
