<?php

// Draws the default share image (public/images/share.png, 1200x630) with GD.
// Usage: php scripts/make-share-image.php <bold-serif.ttf> <sans.ttf> [output.png]
// Example on Windows:
//   php scripts/make-share-image.php C:\Windows\Fonts\georgiab.ttf C:\Windows\Fonts\segoeuib.ttf
// The logo comes from public/images/brand; the picture is committed, so this only
// needs to run when the name, city or colours change.

$serif = $argv[1] ?? null;
$sans = $argv[2] ?? null;
$output = $argv[3] ?? __DIR__.'/../public/images/share.png';

if (! $serif || ! $sans || ! is_file($serif) || ! is_file($sans) || ! function_exists('imagettftext')) {
    fwrite(STDERR, "Usage: php scripts/make-share-image.php <bold-serif.ttf> <sans.ttf> [output.png]\n");
    exit(1);
}

[$w, $h] = [1200, 630];
$image = imagecreatetruecolor($w, $h);
imagealphablending($image, true);

$hex = fn (string $c): array => [hexdec(substr($c, 0, 2)), hexdec(substr($c, 2, 2)), hexdec(substr($c, 4, 2))];
$color = fn (string $c, int $alpha = 0): int => imagecolorallocatealpha($image, ...[...$hex($c), $alpha]);

// Night background with a soft brown glow at the top right, as on the site's hero.
imagefilledrectangle($image, 0, 0, $w, $h, $color('0d141a'));
for ($r = 760; $r > 0; $r -= 4) {
    $alpha = (int) (127 - 40 * (1 - $r / 760) ** 1.6);
    imagefilledellipse($image, 1120, -40, $r * 2, $r * 2, $color('3c1a11', min(127, $alpha)));
}

// A rust bar down the left edge.
imagefilledrectangle($image, 0, 0, 18, $h, $color('bc5234'));

$text = function (string $font, float $size, int $x, int $y, string $c, string $string) use ($image, $color): void {
    imagettftext($image, $size, 0, $x, $y, $color($c), $font, $string);
};

// The logo, on the left, from its largest copy (made by scripts/make-brand.mjs).
$logo = imagecreatefrompng(__DIR__.'/../public/images/brand/logo-534.png');
imagealphablending($logo, true);
[$lw, $lh] = [imagesx($logo), imagesy($logo)];
$width = 600;
$height = (int) round($lh * $width / $lw);
imagecopyresampled($image, $logo, 70, (int) (($h - $height) / 2), 0, 0, $width, $height, $lw, $lh);

// A thin line, then what the studio does and where.
imagefilledrectangle($image, 720, 205, 1110, 207, $color('bc5234'));
$text($sans, 24, 720, 260, 'd06f53', 'CAR DETAILING STUDIO');
$text($serif, 50, 720, 345, 'ffffff', 'Car detailing');
$text($serif, 50, 720, 410, 'ffffff', 'in Winnipeg');
$text($sans, 26, 720, 470, 'cfcfcf', 'darkknightautostudio.ca');

imagepng($image, $output, 9);
echo "Wrote {$output}\n";
