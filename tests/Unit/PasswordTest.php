<?php

declare(strict_types=1);

namespace Dictator\Tests\Unit;

use Password;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PasswordTest extends TestCase
{
    #[DataProvider('acceptablePasswords')]
    public function testAcceptsPasswordsThatFollowTheRules(string $password): void
    {
        self::assertNull(Password::problem($password));
    }

    public static function acceptablePasswords(): iterable
    {
        yield 'exactly 12 characters' => ['Passw0rd!abc'];
        yield 'exactly 256 characters' => ['1!' . str_repeat('a', 254)];
        yield 'letters with accents' => ['Zażółć gęślą 1!'];
        yield 'symbol other than punctuation' => ['Password1234€'];
    }

    #[DataProvider('rejectedPasswords')]
    public function testExplainsWhatIsWrongWithAPassword(string $password, string $expectedProblem): void
    {
        self::assertSame($expectedProblem, Password::problem($password));
    }

    public static function rejectedPasswords(): iterable
    {
        yield 'empty' => ['', 'Password must be at least 12 characters.'];
        yield '11 characters' => ['Passw0rd!ab', 'Password must be at least 12 characters.'];
        yield '257 characters' => ['1!' . str_repeat('a', 255), 'Password can be at most 256 characters.'];
        yield 'no number' => ['Password!!!!', 'Password must include a number and a symbol.'];
        yield 'no symbol' => ['Password1234', 'Password must include a number and a symbol.'];
        yield 'a space is not a symbol' => ['Password 1234', 'Password must include a number and a symbol.'];
    }

    public function testLengthCountsCharactersNotBytes(): void
    {
        // 12 characters, but 24 bytes: must not be rejected as too long or counted as longer
        self::assertNull(Password::problem('ąęółśżźćń1!x'));
        self::assertSame('Password must be at least 12 characters.', Password::problem('ąęółśżźć1!x'));
    }

    public function testHashIsArgon2idAndVerifiesOnlyTheSamePassword(): void
    {
        $hash = Password::hash('Correct-horse-1');

        self::assertStringStartsWith('$argon2id$', $hash);
        self::assertStringNotContainsString('Correct-horse-1', $hash);
        self::assertTrue(Password::verify('Correct-horse-1', $hash));
        self::assertFalse(Password::verify('correct-horse-1', $hash));
        self::assertFalse(Password::verify('', $hash));
    }

    public function testHashingTheSamePasswordTwiceGivesDifferentHashes(): void
    {
        self::assertNotSame(Password::hash('Same-password-1'), Password::hash('Same-password-1'));
    }

    public function testVerifyFailsForAMissingUser(): void
    {
        // null = no account with that email; the check still runs against a dummy hash
        self::assertFalse(Password::verify('anything', null));
    }

    public function testOldBcryptHashesNeedRehashingButCurrentOnesDoNot(): void
    {
        self::assertTrue(Password::needsRehash(password_hash('Old-password-1', PASSWORD_BCRYPT)));
        self::assertFalse(Password::needsRehash(Password::hash('New-password-1')));
    }

    public function testFieldAttributesCarryTheSameRulesAsTheServer(): void
    {
        $attributes = Password::fieldAttributes();

        self::assertStringContainsString('minlength="' . Password::MIN_LENGTH . '"', $attributes);
        self::assertStringContainsString('maxlength="' . Password::MAX_LENGTH . '"', $attributes);
        self::assertStringContainsString('data-rule="password"', $attributes);
        ## ? The browser shows the server's own message for each problem
        self::assertStringContainsString('data-error-too-short="' . e(Password::problem('short1!')) . '"', $attributes);
        self::assertStringContainsString('data-error-needs-number-and-symbol="' . e(Password::problem('long enough but plain')) . '"', $attributes);
    }
}
