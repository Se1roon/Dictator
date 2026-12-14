<?php

declare(strict_types=1);

namespace Dictator\Tests\Unit;

use AccountEmails;
use AlertEmails;
use AlertSettings;
use DateTimeImmutable;
use Incident;
use PHPUnit\Framework\TestCase;
use User;

/**
 * Subjects and bodies of the emails (AccountEmails, AlertEmails). Links use the APP_URL from phpunit.xml.
 */
final class EmailsTest extends TestCase
{
    private static function user(): User
    {
        return new User(id: 7, name: 'Jan Kowalski', email: 'jan@example.com');
    }

    private static function incident(?DateTimeImmutable $resolvedAt = null): Incident
    {
        return new Incident(
            id: 31,
            serverId: 4,
            serverName: 'Billing API',
            serverEndpoint: 'https://billing.example.com/health',
            serverProtocol: 'https',
            startedAt: new DateTimeImmutable('2026-12-13 10:00:00 UTC'),
            resolvedAt: $resolvedAt,
            closeReason: $resolvedAt !== null ? 'recovered' : null,
            cause: 'HTTP 503',
            statusCode: 503,
        );
    }

    private static function settings(int $threshold = 2): AlertSettings
    {
        return new AlertSettings(userId: 7, recipientEmail: 'jan@example.com', notifyDown: true, notifyRecovery: false, failureThreshold: $threshold);
    }

    public function testLinksPointAtTheConfiguredAppUrlWithoutADoubleSlash(): void
    {
        putenv('APP_URL=https://dictator.test/');

        try {
            $body = AccountEmails::fromEnvironment()->passwordChanged(self::user())['body'];
        } finally {
            putenv('APP_URL=https://dictator.test');
        }

        self::assertStringContainsString('https://dictator.test/forgot-password', $body);
        self::assertStringNotContainsString('test//', $body);
    }

    public function testPasswordResetEmailContainsTheOneTimeLink(): void
    {
        $token = str_repeat('ab', 32);
        $email = AccountEmails::fromEnvironment()->passwordReset(self::user(), $token, 60);

        self::assertSame('[Dictator] Reset your password', $email['subject']);
        self::assertStringContainsString('https://dictator.test/reset-password?token=' . $token, $email['body']);
        self::assertStringContainsString('expires in 60 minutes', $email['body']);
        self::assertStringContainsString('Hi Jan Kowalski,', $email['body']);
    }

    public function testRegistrationEmailsDoNotRevealMoreThanTheOwnerShouldKnow(): void
    {
        $emails = AccountEmails::fromEnvironment();

        $welcome = $emails->welcome(self::user());
        $exists = $emails->accountExists(self::user());

        self::assertSame('[Dictator] Your account is ready', $welcome['subject']);
        self::assertStringContainsString('https://dictator.test/login', $welcome['body']);
        self::assertSame('[Dictator] You already have an account', $exists['subject']);
        self::assertStringContainsString('nothing was created or changed', $exists['body']);
        self::assertStringContainsString('https://dictator.test/forgot-password', $exists['body']);
    }

    public function testDownAlertDescribesTheProblemAndLinksToTheIncident(): void
    {
        $email = AlertEmails::fromEnvironment()->down(self::incident(), self::settings(threshold: 3));

        self::assertSame('[Dictator] Billing API is DOWN', $email['subject']);
        self::assertStringContainsString('Endpoint:    https://billing.example.com/health', $email['body']);
        self::assertStringContainsString('Problem:     HTTP 503 · Service unavailable', $email['body']);
        self::assertStringContainsString('(after 3 failed checks in a row)', $email['body']);
        self::assertStringContainsString('https://dictator.test/incidents#incident-31', $email['body']);
        self::assertStringContainsString('https://dictator.test/alert-settings', $email['body']);
    }

    public function testDownAlertAfterTheFirstFailedCheck(): void
    {
        $email = AlertEmails::fromEnvironment()->down(self::incident(), self::settings(threshold: 1));

        self::assertStringContainsString('(after the first failed check)', $email['body']);
    }

    public function testRecoveryEmailShowsTheDowntime(): void
    {
        $email = AlertEmails::fromEnvironment()->recovery(self::incident(new DateTimeImmutable('2026-12-13 10:08:38 UTC')), self::settings());

        self::assertSame('[Dictator] Billing API is back up', $email['subject']);
        self::assertStringContainsString('Downtime:    8m 38s', $email['body']);
    }

    public function testTestEmailSummarisesTheSettings(): void
    {
        $body = AlertEmails::fromEnvironment()->test(self::settings())['body'];

        self::assertStringContainsString('Down alerts:      on, after 2 consecutive failed checks', $body);
        self::assertStringContainsString('Recovery emails:  off', $body);
    }
}
