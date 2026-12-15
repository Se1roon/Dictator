<?php

declare(strict_types=1);

require_once __DIR__ . '/CleanupTask.php';
require_once dirname(__DIR__) . '/uploads/AvatarStorage.php';

/**
 * Deletes profile picture files no account uses any more: a replaced picture whose file couldn't
 * be deleted at the time, an upload cut off halfway (.part), the picture of a deleted account.
 *
 * Files younger than GRACE_SECONDS are left alone: an upload is saved a moment before the account
 * is pointed at it, and that file must not disappear in between.
 */
final class DeleteUnusedAvatars implements CleanupTask
{
    public const GRACE_SECONDS = 3600;

    /**
     * @param Closure(): list<string> $namesInUse file names the accounts point at (users.avatar)
     */
    public function __construct(
        private readonly AvatarStorage $storage,
        private readonly Closure $namesInUse,
        private readonly int $graceSeconds = self::GRACE_SECONDS,
    ) {}

    public function name(): string
    {
        return 'avatar_files';
    }

    public function count(): int
    {
        return count($this->unusedFiles());
    }

    public function run(): int
    {
        $deleted = 0;

        foreach ($this->unusedFiles() as $file)
            if ($this->storage->deleteFile($file))
                $deleted++;

        return $deleted;
    }

    /**
     * @return list<string>
     */
    private function unusedFiles(): array
    {
        return $this->storage->unusedFiles(($this->namesInUse)(), $this->graceSeconds);
    }
}
