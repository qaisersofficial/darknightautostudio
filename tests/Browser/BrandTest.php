<?php

// The logo and the icons: in the header, the footer, the staff area and the head of every page.

test('the logo link is named, goes home, and the picture loads at its stated size', function (int $width, int $height) {
    $page = visit('/about/')->resize($width, 900);

    $info = $page->script(<<<'JS'
        () => {
            const link = document.querySelector('header a[data-brand]');
            const img = link.querySelector('img');
            const box = img.getBoundingClientRect();
            return {
                name: link.getAttribute('aria-label'),
                href: link.getAttribute('href'),
                alt: img.alt,
                loaded: img.complete && img.naturalWidth > 0,
                attrs: [img.getAttribute('width'), img.getAttribute('height')],
                height: Math.round(box.height),
                aspect: Math.abs(box.width / box.height - img.getAttribute('width') / img.getAttribute('height')) < 0.02,
                link: Math.round(link.getBoundingClientRect().height),
                bg: getComputedStyle(link.closest('header')).backgroundColor,
            };
        }
    JS);

    expect($info['name'])->toBe('Dark Knight Auto Studio, home')
        ->and($info['href'])->toBe('/')
        ->and($info['alt'])->toBe('Dark Knight Auto Studio')
        ->and($info['loaded'])->toBeTrue()
        ->and($info['attrs'])->toBe(['534', '322'])
        ->and($info['aspect'])->toBeTrue()
        ->and($info['height'])->toBe($height)
        ->and($info['link'])->toBeGreaterThanOrEqual(44)
        // The logo is drawn for a dark backdrop: the header's near-black.
        ->and($info['bg'])->toBe('rgb(13, 20, 26)');
})->with([[320, 52], [390, 52], [768, 52], [1024, 64], [1440, 64], [1920, 64]]);

test('the footer logo is decoration with the name in text beside it', function () {
    $page = visit('/about/')->resize(390, 900);

    $info = $page->script(<<<'JS'
        () => {
            const img = document.querySelector('footer [data-brand] img');
            return {alt: img.getAttribute('alt'), loaded: img.complete && img.naturalWidth > 0, role: img.getAttribute('role'), names: document.querySelectorAll('img[alt="Dark Knight Auto Studio"]').length};
        }
    JS);

    expect($info)->toBe(['alt' => '', 'loaded' => true, 'role' => null, 'names' => 1]);
});

test('the header and footer with the logo have no accessibility issues', function (string $path, int $width) {
    $page = visit($path)->resize($width, 900);

    expect(axeViolations($page))->toBe([]);
})->with(['/', '/no-such-page/'])->with(WIDTHS);

test('there is no sideways scrolling at 320 pixels, with the menu open or not', function () {
    $page = visit('/contact/')->resize(320, 640);

    expect($page->script('document.documentElement.scrollWidth - document.documentElement.clientWidth'))->toBe(0);

    $page->click('[data-menu-toggle]');

    expect($page->script('document.documentElement.scrollWidth - document.documentElement.clientWidth'))->toBe(0);
});

test('the logo link shows a focus ring that is not hidden', function () {
    $page = visit('/about/')->resize(390, 900);

    $page->script("document.querySelector('header a[data-brand]').focus()");

    $ring = $page->script(<<<'JS'
        () => {
            const link = document.querySelector('header a[data-brand]');
            const style = getComputedStyle(link);
            return {width: parseFloat(style.outlineWidth), style: style.outlineStyle, active: document.activeElement === link};
        }
    JS);

    expect($ring['active'])->toBeTrue()
        ->and($ring['style'])->not->toBe('none')
        ->and($ring['width'])->toBeGreaterThanOrEqual(2);
});

test('the icon files and the manifest are served with the right types', function () {
    $page = visit('/');

    $types = $page->script(<<<'JS'
        async () => {
            const out = {};
            for (const path of ['/favicon.ico', '/favicon-16.png', '/favicon-32.png', '/apple-touch-icon.png', '/android-chrome-192x192.png', '/android-chrome-512x512.png', '/maskable-512x512.png', '/site.webmanifest']) {
                const r = await fetch(path);
                out[path] = [r.status, r.headers.get('content-type').split(';')[0]];
            }
            return out;
        }
    JS);

    // Browsers accept any of the usual names for an .ico file; the host picks one.
    expect($types['/favicon.ico'][0])->toBe(200)->and($types['/favicon.ico'][1])->toBeIn(['image/vnd.microsoft.icon', 'image/x-icon', 'application/ico']);
    unset($types['/favicon.ico']);

    expect($types)->toBe([
        '/favicon-16.png' => [200, 'image/png'],
        '/favicon-32.png' => [200, 'image/png'],
        '/apple-touch-icon.png' => [200, 'image/png'],
        '/android-chrome-192x192.png' => [200, 'image/png'],
        '/android-chrome-512x512.png' => [200, 'image/png'],
        '/maskable-512x512.png' => [200, 'image/png'],
        '/site.webmanifest' => [200, 'application/manifest+json'],
    ]);
});

test('the public pages set no cookie and the manifest parses', function () {
    $page = visit('/');

    expect($page->script('document.cookie'))->toBe('');
    expect($page->script("fetch('/site.webmanifest').then(r => r.json()).then(m => m.name)"))->toBe('Dark Knight Auto Studio');
});

test('the staff sign-in page has the icons and the logo, and no accessibility issues', function () {
    $page = visit('/admin/login');

    $info = $page->script(<<<'JS'
        () => ({
            icons: [...document.querySelectorAll('link[rel~=icon], link[rel=apple-touch-icon], link[rel=manifest]')].map((l) => l.getAttribute('href')),
            logo: [...document.querySelectorAll('img')].map((i) => [i.getAttribute('alt'), i.complete && i.naturalWidth > 0]),
        })
    JS);

    expect($info['icons'])->toContain('/site.webmanifest')
        ->and(implode(' ', $info['icons']))->toContain('favicon-32.png')
        ->and(implode(' ', $info['icons']))->toContain('apple-touch-icon.png');

    expect($info['logo'])->toContain(['Dark Knight Auto Studio logo', true]);

    expect(axeViolations($page))->toBe([]);
});

test('the staff area shows the logo in its top bar and has the icons', function () {
    config(['session.driver' => 'database']);
    $this->actingAs(staff());

    $page = visit('/admin')->resize(1440, 900);
    $page->assertPresent('h1.fi-header-heading');

    $info = $page->script(<<<'JS'
        () => ({
            logo: [...document.querySelectorAll('.fi-topbar img, .fi-sidebar-header img')].map((i) => [i.getAttribute('alt'), i.complete && i.naturalWidth > 0]),
            manifest: document.querySelector('link[rel=manifest]')?.getAttribute('href'),
        })
    JS);

    expect($info['logo'])->not->toBeEmpty()->and($info['logo'][0])->toBe(['Dark Knight Auto Studio logo', true])
        ->and($info['manifest'])->toBe('/site.webmanifest');

    expect(axeViolations($page))->toBe([]);
});
