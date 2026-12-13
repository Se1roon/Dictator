<?php

declare(strict_types=1);

namespace Dictator\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SecurityLog;

/**
 * The sign-in audit lines, read back from a temporary log file.
 */
final class SecurityLogTest extends TestCase
{
    private string $logFile;

    protected function setUp(): void
    {
        $this->logFile = (string) tempnam(sys_get_temp_dir(), 'security-log');
    }

    protected function tearDown(): void
    {
        @unlink($this->logFile);
    }

    /**
     * Logs one event into the temporary file and returns the lines written, without PHP's date prefix.
     * The redirect happens here, inside the test: PHPUnit points error_log at its own capture file
     * before each test and restores the original target afterwards.
     *
     * @param array<string, string|int|bool|null> $context
     * @return list<string>
     */
    private function logLines(string $event, array $context): array
    {
        ini_set('error_log', $this->logFile);
        SecurityLog::event($event, $context);

        $lines = file($this->logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];

        return array_map(static fn (string $line): string => (string) preg_replace('/^\[[^\]]+\] /', '', $line), $lines);
    }

    /**
     * @return array<string, mixed> the JSON part of a line
     */
    private static function context(string $line): array
    {
        return json_decode(substr($line, (int) strpos($line, '{')), true, flags: JSON_THROW_ON_ERROR);
    }

    public function testWritesOneJsonLineWithTheEventAndATimestamp(): void
    {
        $lines = $this->logLines('login_failed', ['reason' => 'wrong_password', 'email' => 'jan@example.com', 'ip' => '10.0.0.1', 'user_id' => 7]);

        self::assertCount(1, $lines);
        self::assertStringStartsWith('security: login_failed {"time":"', $lines[0]);

        $context = self::context($lines[0]);
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $context['time']);
        self::assertSame(['time', 'reason', 'email', 'ip', 'user_id'], array_keys($context));
        self::assertSame(7, $context['user_id']);
    }

    public function testALineBreakInTheInputCannotFakeAnotherEntry(): void
    {
        $forged = "x@example.com\nsecurity: login_succeeded {\"user_id\":1}";
        $lines = $this->logLines('login_failed', ['email' => $forged]);

        self::assertCount(1, $lines);
        self::assertSame($forged, self::context($lines[0])['email']);
    }

    public function testCutsVeryLongValues(): void
    {
        $lines = $this->logLines('login_failed', ['email' => str_repeat('a', 1000)]);

        self::assertSame(str_repeat('a', 254) . '…', self::context($lines[0])['email']);
    }

    public function testInvalidUtf8DoesNotLoseTheEntry(): void
    {
        $lines = $this->logLines('login_failed', ['email' => "bad\xC3(byte"]);

        self::assertCount(1, $lines);
        self::assertStringStartsWith('bad', self::context($lines[0])['email']);
    }
}
