<?php

declare(strict_types=1);

namespace Dictator\Tests\Unit;

use AvatarStorage;
use Cleanup;
use CleanupReport;
use CleanupTask;
use DateTimeImmutable;
use DeleteUnusedAvatars;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * The cleanup job's runner (src/maintenance/Cleanup.php) with stand-in tasks, and its file task
 * (DeleteUnusedAvatars) on a temporary folder. The SQL tasks are tested against the real database
 * by running the job (see README, "Zadanie CRON").
 */
final class CleanupTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/cleanup-test-' . bin2hex(random_bytes(4));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $file)
            unlink($file);

        rmdir($this->directory);
    }

    /**
     * A task that "removes" $left items: the first run removes them all, later runs find nothing.
     */
    private static function task(string $name, int $left, bool $fails = false): CleanupTask
    {
        return new class ($name, $left, $fails) implements CleanupTask {
            public int $runs = 0;

            public function __construct(private string $name, private int $left, private bool $fails) {}

            public function name(): string
            {
                return $this->name;
            }

            public function count(): int
            {
                return $this->left;
            }

            public function run(): int
            {
                $this->runs++;

                if ($this->fails)
                    throw new RuntimeException('database went away');

                $removed = $this->left;
                $this->left = 0;

                return $removed;
            }
        };
    }

    /**
     * @param list<CleanupTask> $tasks
     * @param list<string>|null $log filled with the lines the runner logs
     */
    private static function cleanup(array $tasks, ?array &$log = []): Cleanup
    {
        $log = [];

        return new Cleanup($tasks, static function (string $line) use (&$log): void {
            $log[] = $line;
        });
    }

    public function testRunsEveryTaskAndReportsWhatEachRemoved(): void
    {
        $report = self::cleanup([self::task('checks', 120), self::task('login_attempts', 3)], $log)->run();

        self::assertTrue($report->isOk());
        self::assertFalse($report->dryRun);
        self::assertSame(['checks' => 120, 'login_attempts' => 3], $report->removed);
        self::assertSame(123, $report->total());
        self::assertCount(2, $log);
        self::assertMatchesRegularExpression('/^checks\s+removed 120$/', $log[0]);
    }

    public function testASecondRunFindsNothingLeft(): void
    {
        $cleanup = self::cleanup([self::task('checks', 120), self::task('login_attempts', 3)]);

        $cleanup->run();
        $again = $cleanup->run();

        self::assertTrue($again->isOk());
        self::assertSame(0, $again->total());
    }

    public function testDryRunOnlyCounts(): void
    {
        $task = self::task('checks', 7);

        $report = self::cleanup([$task], $log)->run(dryRun: true);

        self::assertTrue($report->dryRun);
        self::assertSame(['checks' => 7], $report->removed);
        self::assertSame(0, $task->runs);
        self::assertStringContainsString('would remove 7', $log[0]);
    }

    public function testAFailingTaskIsReportedAndTheOthersStillRun(): void
    {
        $after = self::task('remember_tokens', 2);

        $report = self::cleanup([self::task('checks', 5, fails: true), $after], $log)->run();

        self::assertFalse($report->isOk());
        self::assertSame(['checks' => 'database went away'], $report->errors);
        self::assertSame(['remember_tokens' => 2], $report->removed);
        self::assertSame(1, $after->runs);
        self::assertStringContainsString('FAILED: database went away', $log[0]);
    }

    public function testLogLineIsOneLineOfJson(): void
    {
        $report = new CleanupReport(
            new DateTimeImmutable('2026-12-15 03:15:00.000000 UTC'),
            new DateTimeImmutable('2026-12-15 03:15:00.250000 UTC'),
            false,
            ['checks' => 4],
            ['avatar_files' => "can't\nread"],
        );

        $line = $report->logLine();

        self::assertStringStartsWith('cleanup: {', $line);
        self::assertStringNotContainsString("\n", $line, 'an error text cannot add a fake log line');
        $data = json_decode(substr($line, strlen('cleanup: ')), true);
        self::assertSame('2026-12-15T03:15:00Z', $data['time']);
        self::assertSame('failed', $data['status']);
        self::assertSame(['checks' => 4], $data['removed']);
        self::assertSame(250, $data['duration_ms']);
    }

    public function testEmptyResultsStayJsonObjects(): void
    {
        $report = self::cleanup([])->run();

        self::assertStringContainsString('"removed":{}', $report->logLine());
        self::assertStringContainsString('"errors":{}', $report->logLine());
    }

    public function testDeletesOnlyOldPictureFilesNoAccountUses(): void
    {
        $name = static fn (string $c): string => str_repeat($c, 32) . '.webp';
        $files = [
            $name('a') => 7200,            // unused, old           -> deleted
            $name('b') => 60,              // unused, just uploaded -> kept (account not pointed at it yet)
            $name('c') => 7200,            // in use                -> kept
            $name('d') . '.part' => 7200,  // half-written upload   -> deleted
            'notes.txt' => 7200,           // not one of ours       -> kept
        ];

        foreach ($files as $file => $age) {
            file_put_contents($this->directory . '/' . $file, 'x');
            touch($this->directory . '/' . $file, time() - $age);
        }

        $task = new DeleteUnusedAvatars(new AvatarStorage($this->directory), static fn (): array => [$name('c')]);

        self::assertSame('avatar_files', $task->name());
        self::assertSame(2, $task->count());
        self::assertSame(2, $task->run());
        self::assertSame(0, $task->run(), 'a second run finds nothing');

        $left = array_values(array_diff(scandir($this->directory), ['.', '..']));
        sort($left);
        self::assertSame([$name('b'), $name('c'), 'notes.txt'], $left);
    }

    public function testRefusesToDeleteFilesThatAreNotItsOwn(): void
    {
        file_put_contents($this->directory . '/notes.txt', 'x');
        $storage = new AvatarStorage($this->directory);

        self::assertFalse($storage->deleteFile('notes.txt'));
        self::assertFalse($storage->deleteFile('../' . basename($this->directory) . '/notes.txt'));
        self::assertFileExists($this->directory . '/notes.txt');
    }

    public function testKeepsChecksAsLongAsTheHistoryPagesShowThem(): void
    {
        self::assertSame(90, Cleanup::KEEP_CHECKS_DAYS);
    }
}
