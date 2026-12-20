<?php

namespace App\Support;

use GdImage;
use InvalidArgumentException;

/**
 * Makes a small square JPEG from an uploaded photo. The photo is decoded and
 * drawn again, so nothing from the file (such as where it was taken) is kept.
 */
class AvatarImage
{
    public const int SIZE = 256;

    /** Larger pictures would use too much of the server's memory to open. */
    public const int MAX_PIXELS = 16_000_000;

    private const array TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    /**
     * @return string the JPEG as base64
     *
     * @throws InvalidArgumentException with words that can be shown to the person
     */
    public static function encode(string $path): string
    {
        $info = @getimagesize($path);

        if ($info === false || ! in_array($info[2], self::TYPES, true)) {
            throw new InvalidArgumentException('Choose a JPEG, PNG or WebP photo.');
        }

        [$width, $height] = $info;

        if ($width * $height > self::MAX_PIXELS) {
            throw new InvalidArgumentException('That photo is too large. Choose one under 16 megapixels.');
        }

        ini_set('memory_limit', '256M');
        $source = @imagecreatefromstring((string) file_get_contents($path));

        if (! $source instanceof GdImage) {
            throw new InvalidArgumentException('That photo could not be read. Try another one.');
        }

        $side = min($width, $height);
        $square = imagecreatetruecolor(self::SIZE, self::SIZE);
        // Clear parts of a PNG would otherwise turn black.
        imagefill($square, 0, 0, (int) imagecolorallocate($square, 255, 255, 255));
        imagecopyresampled($square, $source, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), self::SIZE, self::SIZE, $side, $side);
        $square = self::upright($square, $info[2] === IMAGETYPE_JPEG ? $path : null);

        ob_start();
        imagejpeg($square, quality: 85);

        return base64_encode((string) ob_get_clean());
    }

    /** Phones often store a photo sideways, with a note saying how to turn it. */
    private static function upright(GdImage $image, ?string $jpeg): GdImage
    {
        if ($jpeg === null || ! function_exists('exif_read_data')) {
            return $image;
        }

        $data = @exif_read_data($jpeg);

        $turn = match ((int) ($data['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $turn === 0 ? $image : (imagerotate($image, $turn, 0) ?: $image);
    }
}
