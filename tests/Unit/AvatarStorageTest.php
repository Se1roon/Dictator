<?php

declare(strict_types=1);

namespace Dictator\Tests\Unit;

use AvatarStorage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Avatar files on disk (src/uploads/AvatarStorage.php), in a temporary folder.
 */
final class AvatarStorageTest extends TestCase
{
    private string $directory;
    private AvatarStorage $storage;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/avatar-storage-test-' . bin2hex(random_bytes(4)) . '/avatars';
        $this->storage = new AvatarStorage($this->directory);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $file)
            unlink($file);

        @rmdir($this->directory);
        @rmdir(dirname($this->directory));
    }

    public function testStoresUnderARandomNameInAFolderItCreates(): void
    {
        $name = $this->storage->store('picture bytes');

        self::assertMatchesRegularExpression('/^[0-9a-f]{32}\.webp$/', $name);
        self::assertSame($this->directory . '/' . $name, $this->storage->path($name));
        self::assertSame('picture bytes', file_get_contents($this->directory . '/' . $name));
        self::assertSame([$this->directory . '/' . $name], glob($this->directory . '/*'), 'no temporary file left');
    }

    public function testNeverReusesAName(): void
    {
        self::assertNotSame($this->storage->store('a'), $this->storage->store('a'));
    }

    public function testDeletesAStoredFile(): void
    {
        $name = $this->storage->store('picture bytes');

        $this->storage->delete($name);

        self::assertNull($this->storage->path($name));
        self::assertFileDoesNotExist($this->directory . '/' . $name);
    }

    public function testIgnoresNothingToDelete(): void
    {
        $this->storage->delete(null);
        $this->storage->delete(str_repeat('a', 32) . '.webp');

        $this->addToAssertionCount(1); ## ? No error is the assertion
    }

    #[DataProvider('foreignNames')]
    public function testOnlyEverTouchesItsOwnFiles(string $name): void
    {
        ## ? A file next to the folder that a crafted name could reach
        $this->storage->store('picture bytes');
        file_put_contents(dirname($this->directory) . '/secret.webp', 'secret');

        self::assertFalse(AvatarStorage::isValidName($name));
        self::assertNull($this->storage->path($name));

        $this->storage->delete($name);
        self::assertFileExists(dirname($this->directory) . '/secret.webp');

        unlink(dirname($this->directory) . '/secret.webp');
    }

    public static function foreignNames(): iterable
    {
        yield 'parent folder' => ['../secret.webp'];
        yield 'absolute path' => ['/etc/passwd'];
        yield 'uploaded name' => ['holiday.webp'];
        yield 'capital hex' => [str_repeat('A', 32) . '.webp'];
        yield 'other extension' => [str_repeat('a', 32) . '.php'];
        yield 'trailing newline' => [str_repeat('a', 32) . ".webp\n"];
        yield 'empty' => [''];
    }
}
