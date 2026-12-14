<?php

declare(strict_types=1);

namespace Dictator\Tests\Unit;

use AvatarProcessor;
use InvalidAvatarException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Checking and re-encoding uploaded profile pictures (src/uploads/AvatarProcessor.php).
 * The pictures are drawn with GD in the test, so no binary fixtures are needed.
 */
final class AvatarProcessorTest extends TestCase
{
    /** @var list<string> */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file)
            @unlink($file);
    }

    #[DataProvider('validPictures')]
    public function testTurnsEveryAcceptedTypeIntoASquareWebp(string $type, string $name): void
    {
        $webp = $this->process($this->picture($type, 400, 300), $name);

        $size = getimagesizefromstring($webp);
        self::assertNotFalse($size);
        self::assertSame('image/webp', $size['mime']);
        self::assertSame([AvatarProcessor::SIZE, AvatarProcessor::SIZE], [$size[0], $size[1]]);
    }

    public static function validPictures(): iterable
    {
        yield 'jpeg' => ['jpeg', 'holiday.jpg'];
        yield 'jpeg, .jpeg and capitals' => ['jpeg', 'HOLIDAY.JPEG'];
        yield 'png' => ['png', 'me.png'];
        yield 'webp' => ['webp', 'me.webp'];
        yield 'small picture is scaled up' => ['png', 'tiny.png'];
    }

    public function testKeepsTheMiddleOfAWidePicture(): void
    {
        ## ? Red | green | blue thirds; after cropping the middle square only green is left
        $image = imagecreatetruecolor(300, 100);
        imagefilledrectangle($image, 0, 0, 99, 99, imagecolorallocate($image, 255, 0, 0));
        imagefilledrectangle($image, 100, 0, 199, 99, imagecolorallocate($image, 0, 255, 0));
        imagefilledrectangle($image, 200, 0, 299, 99, imagecolorallocate($image, 0, 0, 255));

        $avatar = imagecreatefromstring($this->process($this->save($image, 'png'), 'thirds.png'));

        foreach ([[10, 128], [128, 128], [245, 128]] as [$x, $y]) {
            $rgb = imagecolorsforindex($avatar, imagecolorat($avatar, $x, $y));
            self::assertGreaterThan(200, $rgb['green'], "pixel $x,$y");
            self::assertLessThan(60, $rgb['red'] + $rgb['blue'], "pixel $x,$y");
        }
    }

    public function testTurnsASidewaysPhonePhotoUpright(): void
    {
        ## ? Stored sideways: red left half, blue right half. EXIF orientation 6 = "turn 90° clockwise to view",
        ## ? so upright the red half is on top. Without the turn, the middle of the avatar would be blue.
        $image = imagecreatetruecolor(200, 100);
        imagefilledrectangle($image, 0, 0, 99, 99, imagecolorallocate($image, 255, 0, 0));
        imagefilledrectangle($image, 100, 0, 199, 99, imagecolorallocate($image, 0, 0, 255));

        $jpeg = file_get_contents($this->save($image, 'jpeg'));
        $path = $this->file(substr($jpeg, 0, 2) . self::exifOrientation(6) . substr($jpeg, 2));

        $avatar = imagecreatefromstring($this->process($path, 'phone.jpg'));
        $top = imagecolorsforindex($avatar, imagecolorat($avatar, 128, 30));
        $bottom = imagecolorsforindex($avatar, imagecolorat($avatar, 128, 225));

        self::assertGreaterThan(180, $top['red'], 'top is red');
        self::assertLessThan(80, $top['blue'], 'top is red');
        self::assertGreaterThan(180, $bottom['blue'], 'bottom is blue');
        self::assertLessThan(80, $bottom['red'], 'bottom is blue');
    }

    public function testKeepsTransparency(): void
    {
        $image = imagecreatetruecolor(64, 64);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));

        $avatar = imagecreatefromstring($this->process($this->save($image, 'png'), 'clear.png'));

        self::assertSame(127, imagecolorsforindex($avatar, imagecolorat($avatar, 128, 128))['alpha']);
    }

    public function testDropsAnythingHiddenAfterThePicture(): void
    {
        ## ? A real PNG with a PHP script appended passes every type check; re-encoding leaves the script behind
        $path = $this->picture('png', 50, 50);
        file_put_contents($path, '<?php system($_GET["c"]); ?>', FILE_APPEND);

        $webp = $this->process($path, 'innocent.png');

        self::assertStringNotContainsString('<?php', $webp);
        self::assertStringNotContainsString('system', $webp);
    }

    #[DataProvider('rejectedFiles')]
    public function testRejects(string $reason, \Closure $makeFile, string $name): void
    {
        $path = $makeFile($this);

        try {
            $this->process($path, $name);
            self::fail('Expected the file to be rejected.');
        } catch (InvalidAvatarException $exception) {
            self::assertSame($reason, $exception->reason);
        }
    }

    public static function rejectedFiles(): iterable
    {
        yield 'empty file' => ['empty', static fn (self $test): string => $test->file(''), 'me.png'];

        yield 'over the size limit' => ['too_large',
            static fn (self $test): string => $test->file(str_repeat('a', AvatarProcessor::MAX_BYTES + 1)), 'me.png'];

        yield 'text renamed to .png' => ['type', static fn (self $test): string => $test->file('just some text'), 'me.png'];

        yield 'html renamed to .jpg' => ['type',
            static fn (self $test): string => $test->file('<html><script>alert(1)</script></html>'), 'me.jpg'];

        yield 'php script renamed to .png' => ['type',
            static fn (self $test): string => $test->file('<?php echo "hi"; ?>'), 'shell.png'];

        yield 'svg (can carry scripts)' => ['type', static fn (self $test): string => $test->file(
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'), 'me.svg'];

        yield 'gif (not accepted)' => ['type', static fn (self $test): string => $test->picture('gif', 20, 20), 'me.gif'];

        yield 'png named .jpg' => ['extension', static fn (self $test): string => $test->picture('png', 20, 20), 'me.jpg'];

        yield 'png named .php' => ['extension', static fn (self $test): string => $test->picture('png', 20, 20), 'me.php'];

        yield 'png with a double extension' => ['extension',
            static fn (self $test): string => $test->picture('png', 20, 20), 'me.png.php'];

        yield 'no extension' => ['extension', static fn (self $test): string => $test->picture('png', 20, 20), 'me'];

        yield 'wider than allowed' => ['dimensions',
            static fn (self $test): string => $test->picture('png', AvatarProcessor::MAX_SIDE + 1, 1), 'wide.png'];

        ## ? A few hundred bytes claiming 50 000 × 50 000 pixels (10 GB once decoded) is refused before decoding
        yield 'decompression bomb' => ['dimensions',
            static fn (self $test): string => $test->file(self::pngHeader(50_000, 50_000)), 'bomb.png'];

        yield 'valid header, broken data' => ['type',
            static fn (self $test): string => $test->file(self::pngHeader(10, 10)), 'broken.png'];
    }

    #[DataProvider('uploadEntries')]
    public function testChecksTheUploadEntry(mixed $entry, string $reason): void
    {
        $this->expectExceptionObject(new InvalidAvatarException($reason));

        AvatarProcessor::uploadedPath($entry);
    }

    public static function uploadEntries(): iterable
    {
        $entry = static fn (int $error, mixed $tmpName = '/tmp/php123'): array =>
            ['name' => 'me.png', 'type' => 'image/png', 'tmp_name' => $tmpName, 'error' => $error, 'size' => 10];

        yield 'no field' => [null, 'missing'];
        yield 'no file chosen' => [$entry(UPLOAD_ERR_NO_FILE, ''), 'missing'];
        yield 'avatar[] instead of one file' => [['name' => ['a.png'], 'tmp_name' => ['/tmp/x'], 'error' => [0]], 'missing'];
        yield 'over upload_max_filesize' => [$entry(UPLOAD_ERR_INI_SIZE), 'too_large'];
        yield 'over the form limit' => [$entry(UPLOAD_ERR_FORM_SIZE), 'too_large'];
        yield 'cut off' => [$entry(UPLOAD_ERR_PARTIAL), 'upload_failed'];
        yield 'no temporary folder' => [$entry(UPLOAD_ERR_NO_TMP_DIR), 'upload_failed'];
        ## ? A path that wasn't uploaded in this request (e.g. one smuggled in) is never read
        yield 'not an uploaded file' => [$entry(UPLOAD_ERR_OK, '/etc/passwd'), 'upload_failed'];
    }

    public function testListsTheAcceptedExtensionsForTheFilePicker(): void
    {
        self::assertSame('.jpg,.jpeg,.png,.webp', AvatarProcessor::acceptAttribute());
    }

    private function process(string $path, string $name): string
    {
        return (new AvatarProcessor())->process($path, $name);
    }

    /**
     * Draws a simple picture and saves it as $type (jpeg, png, webp, gif). Public for the data providers.
     */
    public function picture(string $type, int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, imagecolorallocate($image, 30, 120, 200));

        return $this->save($image, $type);
    }

    private function save(\GdImage $image, string $type): string
    {
        $path = $this->file('');

        match ($type) {
            'jpeg' => imagejpeg($image, $path),
            'png' => imagepng($image, $path),
            'webp' => imagewebp($image, $path),
            'gif' => imagegif($image, $path),
        };

        return $path;
    }

    /**
     * A temporary file with these bytes, deleted after the test. Public for the data providers.
     */
    public function file(string $bytes): string
    {
        $path = tempnam(sys_get_temp_dir(), 'avatar-test-');
        file_put_contents($path, $bytes);
        $this->files[] = $path;

        return $path;
    }

    /**
     * A JPEG APP1 segment with just an EXIF orientation tag (little-endian TIFF, one IFD0 entry).
     */
    private static function exifOrientation(int $orientation): string
    {
        $tiff = 'II' . pack('vV', 42, 8)
            . pack('v', 1) . pack('vvVvv', 0x0112, 3, 1, $orientation, 0)
            . pack('V', 0);
        $payload = "Exif\0\0" . $tiff;

        return "\xFF\xE1" . pack('n', strlen($payload) + 2) . $payload;
    }

    /**
     * The start of a PNG: signature and an IHDR chunk with these dimensions, but no pixel data.
     */
    private static function pngHeader(int $width, int $height): string
    {
        $data = pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0); ## ? 8-bit RGB
        $chunk = pack('N', strlen($data)) . 'IHDR' . $data . pack('N', crc32('IHDR' . $data));

        return "\x89PNG\r\n\x1a\n" . $chunk . str_repeat("\0", 64);
    }
}
