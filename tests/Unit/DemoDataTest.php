<?php

declare(strict_types=1);

namespace Dictator\Tests\Unit;

use DemoData;
use Password;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Role;
use ServerForm;
use Translator;

/**
 * The demo data (src/demo/DemoData.php) follows the app's own rules: demo accounts could have been
 * registered through the form, and demo servers added through the dialog. Seeding itself needs the
 * database; it's checked by importing database/dictator.sql (README, "Import bazy i dane demonstracyjne").
 */
final class DemoDataTest extends TestCase
{
    public static function accounts(): iterable
    {
        yield 'admin' => [DemoData::ADMIN];
        yield 'user' => [DemoData::USER];
    }

    /**
     * @param array{name: string, email: string, password: string, role: Role, locale: string} $account
     */
    #[DataProvider('accounts')]
    public function testDemoAccountsFollowTheRegistrationRules(array $account): void
    {
        self::assertNull(Password::problem($account['password']), 'the README password passes the password rules');
        self::assertNotFalse(filter_var($account['email'], FILTER_VALIDATE_EMAIL));
        self::assertStringEndsWith('.test', $account['email'], 'a reserved test domain: never a real mailbox');
        self::assertTrue(Translator::isSupported($account['locale']));
    }

    public function testOneDemoAccountPerRole(): void
    {
        self::assertSame(Role::Admin, DemoData::ADMIN['role']);
        self::assertSame(Role::User, DemoData::USER['role']);
        self::assertNotSame(DemoData::ADMIN['email'], DemoData::USER['email']);
        self::assertNotSame(DemoData::ADMIN['password'], DemoData::USER['password']);
        self::assertNotSame(DemoData::ADMIN['locale'], DemoData::USER['locale'], 'one in each language');
    }

    public static function servers(): iterable
    {
        foreach ([...DemoData::USER_SERVERS, ...DemoData::EXTRA_USER_SERVERS, ...DemoData::ADMIN_SERVERS] as $server)
            yield $server['name'] => [$server];
    }

    #[DataProvider('servers')]
    public function testDemoServersCouldBeAddedThroughTheDialog(array $server): void
    {
        $protocol = $server['protocol'] === 'https' ? 'http' : $server['protocol']; ## ? Saved as http (the test server has no TLS)

        $form = ServerForm::fromInput([
            'name' => $server['name'],
            'protocol' => $protocol,
            'endpoint' => $server['endpoint'],
            'interval' => '60',
            'alerts' => true,
        ]);

        self::assertTrue($form->validate(), implode(' ', $form->errors));
        self::assertStringStartsWith('Demo · ', $server['name'], 'seed-demo replaces servers by this prefix');
        self::assertStringContainsString('testtarget', $server['endpoint'], 'only the local test server is ever checked');
    }

    #[DataProvider('servers')]
    public function testPastOutagesFitInTheThirtyDaysOfHistory(array $server): void
    {
        if (($server['outage'] ?? null) === null) {
            $this->addToAssertionCount(1);
            return;
        }

        [$daysAgo, $time, $seconds, $kind] = $server['outage'];

        self::assertGreaterThan(0, $daysAgo);
        self::assertLessThan(30, $daysAgo);
        self::assertMatchesRegularExpression('/^\d\d:\d\d:\d\d$/', $time);
        self::assertGreaterThan(0, $seconds);
        self::assertContains($kind, ['http503', 'timeout']);
    }
}
