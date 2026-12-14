<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/exceptions/InvalidAvatarException.php';

/**
 * Turns an uploaded picture into an avatar: checks what the file really is, then draws a new
 * 256×256 WebP image from its pixels.
 *
 * Nothing of the uploaded file is kept, only the picture: re-encoding drops anything hidden in it
 * (a script appended to a PNG, a "picture" that is really HTML) and its metadata, such as the
 * place a phone photo was taken.
 */
final class AvatarProcessor
{
    public const MAX_BYTES = 5 * 1024 * 1024;
    public const MAX_SIDE = 6000;            ## ? Pixels, either side
    public const MAX_PIXELS = 16_000_000;    ## ? About 64 MB once decoded; checked before decoding
    public const SIZE = 256;                 ## ? The saved avatar is SIZE × SIZE
    private const WEBP_QUALITY = 85;

    ## ? Real type (from the file's bytes) => file name extensions allowed for it
    private const TYPES = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
    ];

    /**
     * The file name extensions accepted, for the file picker: ".jpg,.jpeg,.png,.webp".
     */
    public static function acceptAttribute(): string
    {
        return implode(',', array_map(
            static fn (string $extension): string => '.' . $extension,
            array_merge(...array_values(self::TYPES)),
        ));
    }

    /**
     * Checks an entry of $_FILES and returns its temporary path. The request-level part:
     * did a file arrive at all, completely, through an upload (not a path someone typed in)?
     *
     * @throws InvalidAvatarException
     */
    public static function uploadedPath(mixed $file): string
    {
        ## ? name="avatar[]" would make every field an array; one plain file is the only valid shape
        if (!is_array($file) || !is_int($file['error'] ?? null) || !is_string($file['tmp_name'] ?? null))
            throw new InvalidAvatarException('missing');

        $problem = match ($file['error']) {
            UPLOAD_ERR_OK => null,
            UPLOAD_ERR_NO_FILE => 'missing',
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'too_large',
            default => 'upload_failed', ## ? Partial upload, no temporary folder, ...
        };

        if ($problem !== null)
            throw new InvalidAvatarException($problem);

        if (!is_uploaded_file($file['tmp_name']))
            throw new InvalidAvatarException('upload_failed');

        return $file['tmp_name'];
    }

    /**
     * Validates the picture at $path and returns the avatar as WebP bytes.
     *
     * @param string $originalName the name the browser sent; only its extension is looked at
     * @throws InvalidAvatarException
     */
    public function process(string $path, string $originalName): string
    {
        $bytes = @filesize($path);

        if ($bytes === false || $bytes === 0)
            throw new InvalidAvatarException('empty');

        if ($bytes > self::MAX_BYTES)
            throw new InvalidAvatarException('too_large');

        ## ? The type comes from the file's bytes, never from the browser's Content-Type or the name
        $type = (new finfo(FILEINFO_MIME_TYPE))->file($path);

        if (!is_string($type) || !isset(self::TYPES[$type]))
            throw new InvalidAvatarException('type');

        ## ? "photo.png" that is really a JPEG is refused, so nothing relies on a misleading name
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!in_array($extension, self::TYPES[$type], true))
            throw new InvalidAvatarException('extension');

        ## ? Reads only the header: a small file claiming 50 000 × 50 000 pixels is refused before decoding
        $size = @getimagesize($path);

        if ($size === false || $size['mime'] !== $type)
            throw new InvalidAvatarException('type');

        [$width, $height] = $size;

        if ($width < 1 || $height < 1
            || $width > self::MAX_SIDE || $height > self::MAX_SIDE
            || $width * $height > self::MAX_PIXELS)
            throw new InvalidAvatarException('dimensions');

        $image = match ($type) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
        };

        if ($image === false)
            throw new InvalidAvatarException('type'); ## ? A valid header with broken image data

        if ($type === 'image/jpeg')
            $image = self::uprightJpeg($image, $path);

        return self::encodeSquare($image);
    }

    /**
     * Crops the middle square of the picture and scales it to SIZE × SIZE, as WebP.
     */
    private static function encodeSquare(\GdImage $image): string
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $side = min($width, $height);

        $avatar = imagecreatetruecolor(self::SIZE, self::SIZE);

        ## ? Keep transparency (PNG, WebP) instead of turning it black
        imagealphablending($avatar, false);
        imagesavealpha($avatar, true);
        imagefill($avatar, 0, 0, imagecolorallocatealpha($avatar, 0, 0, 0, 127));

        imagecopyresampled(
            $avatar, $image,
            0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2),
            self::SIZE, self::SIZE, $side, $side,
        );

        ob_start();
        $encoded = imagewebp($avatar, null, self::WEBP_QUALITY);
        $webp = (string) ob_get_clean();

        if (!$encoded || $webp === '')
            throw new \RuntimeException('Could not encode the avatar as WebP.');

        return $webp;
    }

    /**
     * Phones save photos sideways and note in EXIF which way is up. The metadata is dropped,
     * so the turn is applied to the pixels instead.
     */
    private static function uprightJpeg(\GdImage $image, string $path): \GdImage
    {
        if (!function_exists('exif_read_data'))
            return $image;

        $exif = @exif_read_data($path, 'IFD0');
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        ## ? EXIF orientation => [flip first, then degrees counter-clockwise]
        [$flip, $angle] = match ($orientation) {
            2 => [IMG_FLIP_HORIZONTAL, 0],
            3 => [null, 180],
            4 => [IMG_FLIP_VERTICAL, 0],
            5 => [IMG_FLIP_HORIZONTAL, 90],
            6 => [null, 270],
            7 => [IMG_FLIP_HORIZONTAL, 270],
            8 => [null, 90],
            default => [null, 0],
        };

        if ($flip !== null)
            imageflip($image, $flip);

        if ($angle !== 0) {
            $rotated = imagerotate($image, $angle, 0);

            if ($rotated !== false)
                $image = $rotated;
        }

        return $image;
    }
}
