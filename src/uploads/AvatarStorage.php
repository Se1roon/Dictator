<?php

declare(strict_types=1);

/**
 * Avatar files on disk. They live in the uploads volume (docker-compose.yaml), outside public/,
 * so Nginx never serves them directly and nothing in them can ever run as PHP; the app hands them
 * out itself (AccountController::avatar()) after checking who is asking.
 *
 * File names are random (32 hex characters + ".webp") and chosen here, never taken from the upload,
 * so a name can't point outside the folder ("../../index.php") or overwrite another user's picture.
 */
final class AvatarStorage
{
    public const DEFAULT_DIRECTORY = '/var/lib/dictator/uploads/avatars';
    private const NAME_PATTERN = '/^[0-9a-f]{32}\.webp\z/'; ## ? \z, not $: $ would also accept a trailing newline

    public function __construct(private readonly string $directory = self::DEFAULT_DIRECTORY) {}

    public static function isValidName(string $name): bool
    {
        return preg_match(self::NAME_PATTERN, $name) === 1;
    }

    /**
     * Saves an avatar under a new random name and returns that name.
     */
    public function store(string $webp): string
    {
        if (!is_dir($this->directory) && !@mkdir($this->directory, 0750, true) && !is_dir($this->directory))
            throw new \RuntimeException('Cannot create the avatar folder.');

        $name = bin2hex(random_bytes(16)) . '.webp';
        $path = $this->directory . '/' . $name;

        ## ? Written under a temporary name and renamed, so a half-written file is never served
        $temporary = $path . '.part';

        if (@file_put_contents($temporary, $webp, LOCK_EX) !== strlen($webp) || !@rename($temporary, $path)) {
            @unlink($temporary);
            throw new \RuntimeException('Cannot save the avatar.');
        }

        @chmod($path, 0640);

        return $name;
    }

    /**
     * Full path of a stored avatar, or null when the name isn't one of ours or the file is gone.
     */
    public function path(string $name): ?string
    {
        if (!self::isValidName($name))
            return null;

        $path = $this->directory . '/' . $name;

        return is_file($path) ? $path : null;
    }

    /**
     * Deletes an avatar (a replaced or removed one). Unknown names and missing files are ignored.
     */
    public function delete(?string $name): void
    {
        $path = $name !== null ? $this->path($name) : null;

        if ($path !== null)
            @unlink($path);
    }

    /**
     * Files in the folder that are not in $inUse and are older than $graceSeconds: pictures no account
     * points at, and half-written uploads (".part"). Anything else in the folder is never touched.
     *
     * @param list<string> $inUse file names the accounts point at
     * @return list<string> file names, for deleteFile()
     */
    public function unusedFiles(array $inUse, int $graceSeconds, ?int $now = null): array
    {
        $now ??= time();
        $inUse = array_flip($inUse);
        $unused = [];

        foreach (scandir($this->directory) ?: [] as $file) {
            if (!self::isOwnFile($file) || isset($inUse[$file]))
                continue;

            $modifiedAt = @filemtime($this->directory . '/' . $file);

            if ($modifiedAt !== false && $now - $modifiedAt >= $graceSeconds)
                $unused[] = $file;
        }

        return $unused;
    }

    /**
     * Deletes one of the folder's own files (a picture or a ".part" leftover).
     *
     * @return bool false when it isn't one of ours or is already gone
     */
    public function deleteFile(string $file): bool
    {
        return self::isOwnFile($file) && @unlink($this->directory . '/' . $file);
    }

    /**
     * A name this class gives files: "<32 hex>.webp", or the same with ".part" while being written.
     */
    private static function isOwnFile(string $file): bool
    {
        return self::isValidName(str_ends_with($file, '.part') ? substr($file, 0, -5) : $file);
    }
}
