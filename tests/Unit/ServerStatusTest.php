<?php

declare(strict_types=1);

namespace Dictator\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Server;
use Translator;

/**
 * What the server page and GET /servers/{id}/status (JSON) say about a server's state.
 * Both use these Server methods, so the page and its live updates always match.
 */
final class ServerStatusTest extends TestCase
{
    protected function tearDown(): void
    {
        Translator::setCurrent('en');
    }

    /**
     * @param array<string, mixed> $overrides columns of the servers table
     */
    private static function server(array $overrides = []): Server
    {
        return Server::fromRow($overrides + [
            'id' => 7,
            'user_id' => 1,
            'name' => 'API',
            'protocol' => 'https',
            'endpoint' => 'https://api.example.com/health',
            'check_interval_seconds' => 60,
            'timeout_seconds' => 10,
            'alerts_enabled' => true,
            'paused_at' => null,
            'created_at' => '2026-12-01 10:00:00+00',
            'updated_at' => '2026-12-01 10:00:00+00',
            'status' => 'up',
            'consecutive_failures' => 0,
            'last_checked_at' => null,
            'last_response_ms' => null,
            'last_status_code' => null,
            'last_error' => null,
        ]);
    }

    #[DataProvider('statuses')]
    public function testStatusLabel(array $row, string $status, string $short, string $long): void
    {
        $server = self::server($row);

        self::assertSame($status, $server->displayStatus());
        self::assertSame($short, $server->statusLabel());
        self::assertSame($long, $server->statusLabel(long: true));
    }

    public static function statuses(): iterable
    {
        yield 'up' => [['status' => 'up'], 'up', 'Up', 'Operational'];
        yield 'down' => [['status' => 'down'], 'down', 'Down', 'Down'];
        yield 'not checked yet' => [['status' => 'pending'], 'pending', 'Pending', 'Pending'];
        yield 'paused wins over down' => [['status' => 'down', 'paused_at' => '2026-12-02 08:00:00+00'], 'paused', 'Paused', 'Paused'];
    }

    public function testStatusLabelFollowsTheLanguage(): void
    {
        Translator::setCurrent('pl');

        self::assertSame('Sprawny', self::server()->statusLabel(long: true));
    }

    public function testNeverChecked(): void
    {
        $server = self::server(['status' => 'pending']);

        self::assertSame('Not checked yet', $server->lastCheckSummary());
        self::assertSame('—', $server->lastResponseText());
        self::assertFalse($server->lastCheckFailed());
    }

    public function testSuccessfulCheck(): void
    {
        $server = self::server([
            'last_checked_at' => (new DateTimeImmutable('-12 seconds'))->format(DATE_ATOM),
            'last_response_ms' => 182,
            'last_status_code' => 200,
        ]);

        self::assertStringStartsWith('Last check ', $server->lastCheckSummary());
        self::assertStringEndsWith(' · HTTP 200', $server->lastCheckSummary());
        self::assertSame('182 ms', $server->lastResponseText());
    }

    public function testFailedCheckShowsWhatWentWrongInsteadOfATime(): void
    {
        $server = self::server([
            'status' => 'down',
            'last_checked_at' => (new DateTimeImmutable('-5 seconds'))->format(DATE_ATOM),
            'last_response_ms' => 40,
            'last_status_code' => 500,
            'last_error' => 'HTTP 500',
        ]);

        self::assertTrue($server->lastCheckFailed());
        self::assertStringContainsString('500', $server->lastCheckSummary());
        self::assertStringNotContainsString('ms', $server->lastResponseText());
    }
}
