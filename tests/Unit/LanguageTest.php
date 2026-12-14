<?php

declare(strict_types=1);

namespace Dictator\Tests\Unit;

use Language;
use LanguageController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Choosing the language of a request, and where the PL/EN switch may send the visitor back to.
 */
final class LanguageTest extends TestCase
{
    protected function setUp(): void
    {
        unset($_COOKIE[Language::COOKIE], $_SERVER['HTTP_ACCEPT_LANGUAGE']);
    }

    protected function tearDown(): void
    {
        unset($_COOKIE[Language::COOKIE], $_SERVER['HTTP_ACCEPT_LANGUAGE']);
    }

    #[DataProvider('browserLanguages')]
    public function testPicksTheSupportedLanguageTheBrowserPrefers(string $header, string $expected): void
    {
        self::assertSame($expected, Language::fromAcceptLanguage($header));
    }

    public static function browserLanguages(): iterable
    {
        yield 'Polish browser' => ['pl-PL,pl;q=0.9,en-US;q=0.8,en;q=0.7', 'pl'];
        yield 'English browser' => ['en-US,en;q=0.9', 'en'];
        yield 'English first, Polish second' => ['en-GB,en;q=0.9,pl;q=0.8', 'en'];
        yield 'quality decides, not order' => ['en;q=0.5,pl;q=0.9', 'pl'];
        yield 'unsupported languages are skipped' => ['de-DE,de;q=0.9,pl;q=0.5', 'pl'];
        yield 'nothing supported' => ['de-DE,fr;q=0.9', 'en'];
        yield 'q=0 means "not this one"' => ['pl;q=0,en;q=0.1', 'en'];
        yield 'empty header' => ['', 'en'];
        yield 'garbage' => [';;;q=abc,,', 'en'];
    }

    public function testTheChosenLanguageWinsOverTheAccountAndTheBrowser(): void
    {
        $_COOKIE[Language::COOKIE] = 'pl';
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'en-US';

        self::assertSame('pl', Language::resolve(static fn (): string => 'en'));
    }

    public function testWithoutAChoiceTheAccountsLanguageIsUsed(): void
    {
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'en-US';

        self::assertSame('pl', Language::resolve(static fn (): string => 'pl'));
    }

    public function testAnInvalidCookieIsIgnored(): void
    {
        $_COOKIE[Language::COOKIE] = '../../etc/passwd';
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'pl';

        self::assertSame('pl', Language::resolve(static fn (): ?string => null));
        self::assertNull(Language::chosen());
    }

    public function testTheAccountIsOnlyAskedWhenThereIsNoChoice(): void
    {
        $_COOKIE[Language::COOKIE] = 'en';
        $asked = false;

        Language::resolve(static function () use (&$asked): ?string {
            $asked = true;
            return 'pl';
        });

        self::assertFalse($asked, 'no database lookup when the browser already chose');
    }

    #[DataProvider('returnPaths')]
    public function testTheSwitchOnlyReturnsToPagesOnThisSite(string $requested, string $expected): void
    {
        self::assertSame($expected, LanguageController::safeReturnPath($requested));
    }

    public static function returnPaths(): iterable
    {
        yield 'a page' => ['/servers/3', '/servers/3'];
        yield 'with a query' => ['/incidents?range=7&q=api', '/incidents?range=7&q=api'];
        yield 'another site' => ['https://evil.test/', '/'];
        yield 'protocol-relative' => ['//evil.test/x', '/'];
        yield 'backslash trick' => ['/\\evil.test', '/'];
        yield 'javascript' => ['javascript:alert(1)', '/'];
        yield 'header injection' => ["/login\r\nSet-Cookie: x=1", '/'];
        yield 'empty' => ['', '/'];
    }
}
