<?php

use App\Models\Setting;
use App\Support\Photo;
use App\Support\Seo;

beforeEach(fn () => $this->withoutVite());

const ICON_FILES = [
    ['/favicon.ico', 'image/vnd.microsoft.icon'],
    ['/favicon-16.png', 'image/png'],
    ['/favicon-32.png', 'image/png'],
    ['/apple-touch-icon.png', 'image/png'],
    ['/android-chrome-192x192.png', 'image/png'],
    ['/android-chrome-512x512.png', 'image/png'],
    ['/maskable-512x512.png', 'image/png'],
];

/** The links in a page's head, as [rel => [attributes...]]. */
function headLinks(string $html): array
{
    preg_match_all('~<link rel="(icon|apple-touch-icon|manifest)"([^>]*)>~', $html, $matches, PREG_SET_ORDER);

    return array_map(fn (array $m): array => ['rel' => $m[1], 'attributes' => $m[2]], $matches);
}

test('every public page links the icons and the manifest', function (string $path) {
    $html = $this->get($path)->assertOk()->getContent();

    expect($html)
        ->toContain('<link rel="icon" href="/favicon.ico" sizes="48x48">')
        ->toContain('<link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png">')
        ->toContain('<link rel="icon" type="image/png" sizes="16x16" href="/favicon-16.png">')
        ->toContain('<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">')
        ->toContain('<link rel="manifest" href="/site.webmanifest">')
        ->toContain('<meta name="theme-color" content="#0d141a">');
})->with(['/', '/about/', '/contact/', '/book-now/', '/interior-detailing/', '/diy-blog/']);

test('the icon files exist, are the right size and are served', function (string $path, string $type) {
    $file = public_path(ltrim($path, '/'));

    expect($file)->toBeFile()->and(filesize($file))->toBeLessThan(60_000);

    if (str_ends_with($path, '.png')) {
        $size = getimagesize($file);
        $stated = preg_match('~(\d+)(?:x(\d+))?\.png$~', $path, $m) === 1 ? (int) $m[1] : null;

        expect($size['mime'])->toBe('image/png');
        expect($size[0])->toBe($size[1]);

        if ($stated !== null && ! str_contains($path, 'icon.png')) {
            expect($size[0])->toBe($stated);
        }
    }
})->with(ICON_FILES);

test('apple touch icon is 180 pixels and opaque', function () {
    $size = getimagesize(public_path('apple-touch-icon.png'));
    expect([$size[0], $size[1]])->toBe([180, 180]);

    $image = imagecreatefrompng(public_path('apple-touch-icon.png'));
    imagepalettetotruecolor($image);
    // iPhones fill see-through corners with black, so the corners must be solid.
    expect((imagecolorat($image, 0, 0) >> 24) & 0x7F)->toBe(0);
});

test('favicon.ico holds 16, 32 and 48 pixel pictures', function () {
    $bytes = file_get_contents(public_path('favicon.ico'));
    $header = unpack('vreserved/vtype/vcount', $bytes);

    expect($header)->toBe(['reserved' => 0, 'type' => 1, 'count' => 3]);

    $sizes = [];
    for ($i = 0; $i < 3; $i++) {
        $entry = unpack('Cwidth/Cheight', substr($bytes, 6 + 16 * $i, 2));
        $sizes[] = $entry['width'];
    }

    expect($sizes)->toBe([16, 32, 48]);
});

test('the manifest is valid JSON with the name, colours and real icons', function () {
    $response = $this->get('/site.webmanifest')->assertOk();

    expect($response->headers->get('Content-Type'))->toStartWith('application/manifest+json');

    $manifest = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);

    expect($manifest)
        ->name->toBe('Dark Knight Auto Studio')
        ->short_name->not->toBeEmpty()
        ->theme_color->toBe('#0d141a')
        ->background_color->toBe('#0d141a')
        ->start_url->toBe('/');

    expect($manifest['icons'])->not->toBeEmpty();
    foreach ($manifest['icons'] as $icon) {
        $file = public_path(ltrim($icon['src'], '/'));
        expect($file)->toBeFile();
        expect(getimagesize($file)[0].'x'.getimagesize($file)[1])->toBe($icon['sizes']);
    }

    expect(collect($manifest['icons'])->pluck('purpose')->all())->toContain('maskable');
});

test('the manifest sets no cookie and still answers while the site is closed to search engines', function () {
    config(['site.indexable' => false]);

    $this->get('/site.webmanifest')->assertOk()->assertHeaderMissing('Set-Cookie');
});

test('the logo comes in three formats and sizes with the width and height listed', function () {
    $logo = Photo::find('images/brand/logo');

    expect($logo)->not->toBeNull()
        ->and($logo['width'])->toBe(534)
        ->and($logo['src'])->toEndWith('.png')
        ->and($logo['avif'])->toContain('logo-180.avif 180w')
        ->and($logo['webp'])->toContain('logo-534.webp 534w');

    foreach ([180, 360, 534] as $width) {
        foreach (['avif', 'webp', 'png'] as $ending) {
            $file = public_path("images/brand/logo-{$width}.{$ending}");
            expect($file)->toBeFile();
            expect(filesize($file))->toBeLessThan(70_000);
        }
    }

    $png = getimagesize(public_path('images/brand/logo-534.png'));
    expect($png[0])->toBe($logo['width'])->and($png[1])->toBe($logo['height']);
});

test('the header logo is a link home with a name, a size and no repeated alt text', function () {
    $html = $this->get('/about/')->assertOk()->getContent();

    $dom = new DOMDocument;
    @$dom->loadHTML($html);
    $xpath = new DOMXPath($dom);

    $links = $xpath->query('//header//a[@data-brand]');
    expect($links)->toHaveCount(1);

    $link = $links->item(0);
    expect($link->getAttribute('href'))->toBe('/')
        ->and($link->getAttribute('aria-label'))->toBe('Dark Knight Auto Studio, home');

    $image = $xpath->query('.//img', $link)->item(0);
    expect($image->getAttribute('alt'))->toBe('Dark Knight Auto Studio')
        ->and($image->getAttribute('width'))->toBe('534')
        ->and($image->getAttribute('height'))->toBe('322')
        ->and($image->getAttribute('loading'))->toBe('eager');

    // The copy in the footer is decoration: its text is next to it.
    $footerImage = $xpath->query('//footer//img[contains(@src, "brand/logo")]')->item(0);
    expect($footerImage->getAttribute('alt'))->toBe('')
        ->and($footerImage->getAttribute('width'))->toBe('534');

    // Only one image on the page is named "Dark Knight Auto Studio".
    expect($xpath->query('//img[@alt="Dark Knight Auto Studio"]'))->toHaveCount(1);
});

test('the not found page links the icons too', function () {
    $this->get('/no-such-page/')->assertNotFound()->assertSee('<link rel="manifest" href="/site.webmanifest">', escape: false);
});

test('the not found page has the header logo', function () {
    $this->get('/no-such-page/')->assertNotFound()->assertSee('images/brand/logo-', escape: false);
});

test('the business linked data and the publisher carry the logo with an absolute address and size', function () {
    $settings = Setting::current();

    $business = Seo::business($settings, 'x');

    expect($business['logo'])->toMatchArray(['@type' => 'ImageObject', 'width' => 534, 'height' => 322])
        ->and($business['logo']['url'])->toStartWith(rtrim(config('app.url'), '/').'/images/brand/logo-534.png')
        ->and(Seo::publisher($settings)['logo']['url'])->toBe($business['logo']['url']);

    config(['site.indexable' => true]);
    $html = $this->get('/')->getContent();
    expect($html)->toContain('"logo":{"@type":"ImageObject","url":"'.rtrim(config('app.url'), '/').'/images/brand/logo-534.png"');
});

test('the share image is 1200 by 630', function () {
    $size = getimagesize(public_path('images/share.png'));

    expect([$size[0], $size[1]])->toBe([Seo::SHARE_IMAGE_WIDTH, Seo::SHARE_IMAGE_HEIGHT]);
});

test('the logo stands out from the header colour', function () {
    $image = imagecreatefrompng(public_path('images/brand/logo-534.png'));
    imagepalettetotruecolor($image);
    $luminance = function (array $rgb): float {
        [$r, $g, $b] = array_map(fn (int $c): float => ($c /= 255) <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4, $rgb);

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    };
    $ink = $luminance([0x0D, 0x14, 0x1A]);
    $contrast = fn (float $l): float => ($l + 0.05) / ($ink + 0.05);

    $solid = 0;
    $visible = 0;
    for ($x = 0; $x < imagesx($image); $x += 2) {
        for ($y = 0; $y < imagesy($image); $y += 2) {
            $c = imagecolorat($image, $x, $y);
            if ((($c >> 24) & 0x7F) > 8) { // mostly opaque
                continue;
            }
            $solid++;
            if ($contrast($luminance([($c >> 16) & 255, ($c >> 8) & 255, $c & 255])) >= 3.0) {
                $visible++;
            }
        }
    }

    // The silver name and the gold edges are what readers pick the logo out by; the black car is shading.
    expect($visible / $solid)->toBeGreaterThan(0.12);
});
