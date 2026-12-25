<?php

// The studio's own pictures and videos: what they look like to a screen reader,
// how they load, and that they respect reduced motion.

/** The home page and the four service pages that have a photo. */
const MEDIA_PAGES = ['/', '/interior-detailing/', '/exterior-detailing/', '/headlight-polish/', '/full-body-wash/'];

test('axe finds nothing on pages with pictures and videos, at every width', function (string $path, int $width) {
    $page = visit($path)->resize($width, 900);

    expect(axeViolations($page))->toBe([])
        ->and($page->script('document.documentElement.scrollWidth - document.documentElement.clientWidth'))->toBe(0);
})->with(MEDIA_PAGES)->with(WIDTHS);

test('every picture has a description or is marked as decoration, with its size, and loads', function (string $path, int $width) {
    $page = visit($path)->resize($width, 900);
    $page->script('window.scrollTo(0, document.body.scrollHeight)');
    $page->wait(1);

    $problems = $page->script(<<<'JS'
        () => [...document.querySelectorAll('main img, footer img, header img')].flatMap((image) => {
            const found = [];
            const name = image.currentSrc || image.src;
            if (!image.hasAttribute('alt')) found.push('no alt: ' + name);
            // Only the picture behind the home page's heading and the footer's second copy of the logo (its name is in text beside it) are decoration.
            if (image.getAttribute('alt') === '' && !image.classList.contains('hero-image') && !image.closest('footer [data-brand]')) found.push('empty alt: ' + name);
            if (image.alt !== '' && (image.alt.length < 20 || /\.(jpe?g|png|webp|avif)/i.test(image.alt))) found.push('weak alt: ' + image.alt);
            if (!(image.getAttribute('width') > 0 && image.getAttribute('height') > 0)) found.push('no size: ' + name);
            if (!image.complete || image.naturalWidth === 0) found.push('not loaded: ' + name);
            return found;
        })
    JS);

    expect($problems)->toBe([]);
})->with(MEDIA_PAGES)->with([390, 1440]);

test('a picture is lazy only when it is below the first screen', function (string $path, int $width) {
    $page = visit($path)->resize($width, 900);

    $wrong = $page->script(<<<'JS'
        () => [...document.querySelectorAll('main img')].filter((image) => {
            const top = image.getBoundingClientRect().top + scrollY;
            return (top < innerHeight && image.loading === 'lazy') || (top > innerHeight * 2 && image.loading !== 'lazy');
        }).map((image) => image.currentSrc)
    JS);

    expect($wrong)->toBe([]);
})->with(MEDIA_PAGES)->with([390, 1440]);

test('nothing on the page jumps as pictures load', function (string $path, int $width) {
    $page = visit($path)->resize($width, 900);

    $shift = $page->script(<<<'JS'
        async () => {
            let total = 0;
            new PerformanceObserver((list) => {
                for (const entry of list.getEntries()) if (!entry.hadRecentInput) total += entry.value;
            }).observe({ type: 'layout-shift', buffered: true });
            // Down the whole page, so that pictures further down load too.
            for (let y = 0; y <= document.body.scrollHeight; y += 400) {
                scrollTo(0, y);
                await new Promise((resolve) => setTimeout(resolve, 120));
            }
            await new Promise((resolve) => setTimeout(resolve, 600));
            return total;
        }
    JS);

    expect($shift)->toBeLessThan(0.02);
})->with(MEDIA_PAGES)->with([390, 1440]);

test('the home page picture drifts for four seconds and stops, and not at all when the device asks for less motion', function () {
    $page = visit('/')->resize(1440, 900);

    // Under 5 seconds and once, so it needs no pause button (WCAG 2.2.2).
    expect($page->script("getComputedStyle(document.querySelector('.hero-image')).animationName"))->toBe('hero-drift')
        ->and($page->script("getComputedStyle(document.querySelector('.hero-image')).animationDuration"))->toBe('4s')
        ->and($page->script("getComputedStyle(document.querySelector('.hero-image')).animationIterationCount"))->toBe('1');

    $still = visit('/', ['reducedMotion' => 'reduce'])->resize(1440, 900);

    expect($still->script("getComputedStyle(document.querySelector('.hero-image')).animationName"))->toBe('none')
        ->and($still->script('document.getAnimations().length'))->toBe(0);
});

// Measured, not assumed: the text is hidden, the page photographed, and the
// brightest spot behind each line of text is compared with white.
test('white text on the home page picture stays readable wherever the picture is bright', function (int $width) {
    $page = visit('/', ['reducedMotion' => 'reduce'])->resize($width, 900);

    $boxes = $page->script(<<<'JS'
        () => {
            const section = document.querySelector('.hero');
            // Through the element's style object: the page's content policy blocks a style element.
            for (const element of section.querySelectorAll('.container-content, .container-content *')) {
                element.style.setProperty('color', 'transparent', 'important');
                element.style.setProperty('background', 'none', 'important');
                element.style.setProperty('border-color', 'transparent', 'important');
            }
            return [...section.querySelectorAll('.container-content h1 span, .container-content > p, .container-content a')]
                .filter((element) => element.checkVisibility())
                .map((element) => { const box = element.getBoundingClientRect(); return [box.left, box.top, box.width, box.height]; });
        }
    JS);

    $name = 'hero-contrast-'.$width.'.png';
    $file = base_path('tests/Browser/Screenshots/'.$name);
    @mkdir(dirname($file), 0777, true);
    $page->screenshot(false, $name);

    $image = imagecreatefrompng($file);
    $ratio = imagesx($image) / $width;
    $worst = 0.0;

    foreach ($boxes as [$left, $top, $boxWidth, $boxHeight]) {
        for ($y = (int) ($top * $ratio); $y < (int) (($top + $boxHeight) * $ratio); $y += 2) {
            for ($x = (int) ($left * $ratio); $x < (int) (($left + $boxWidth) * $ratio); $x += 2) {
                $rgb = imagecolorat($image, $x, $y);
                $channels = array_map(function (int $value): float {
                    $value /= 255;

                    return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
                }, [($rgb >> 16) & 255, ($rgb >> 8) & 255, $rgb & 255]);
                $worst = max($worst, 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2]);
            }
        }
    }

    @unlink($file);

    // White text needs 4.5 to 1: the background may be at most 0.183 bright.
    expect($boxes)->not->toBeEmpty()
        ->and(1.05 / ($worst + 0.05))->toBeGreaterThanOrEqual(4.5);
})->with([320, 390, 768, 1024, 1440, 1920]);

test('the videos have controls, do not start by themselves, download nothing until played, and are described in text', function () {
    $page = visit('/')->resize(1440, 900);

    $problems = $page->script(<<<'JS'
        () => [...document.querySelectorAll('video')].flatMap((video) => {
            const found = [];
            const described = document.getElementById(video.getAttribute('aria-describedby'));
            if (!video.controls) found.push('no controls');
            if (video.autoplay || video.loop) found.push('moves by itself');
            if (video.preload !== 'none') found.push('preloads');
            if (!video.paused) found.push('is playing');
            if (!video.poster) found.push('no poster');
            if (!video.getAttribute('aria-label')) found.push('no name');
            if (!described || described.textContent.trim().length < 60) found.push('no text version');
            if (video.querySelector('source')?.type !== 'video/mp4') found.push('not MP4');
            if (video.querySelector('track')) found.push('has a caption track, but the videos have no sound');
            return found;
        })
    JS);

    expect($problems)->toBe([])
        ->and($page->script("document.querySelectorAll('video').length"))->toBe(5)
        // preload="none": the MP4 files are not requested until someone presses play.
        ->and($page->script("performance.getEntriesByType('resource').filter((entry) => entry.name.endsWith('.mp4')).length"))->toBe(0);
});

test('each video file is served with the right type, and is small', function () {
    $page = visit('/');

    $files = $page->script(<<<'JS'
        async () => Promise.all([...document.querySelectorAll('video source')].map(async (source) => {
            const response = await fetch(source.src, { method: 'HEAD' });
            return [response.status, response.headers.get('content-type'), Number(response.headers.get('content-length'))];
        }))
    JS);

    expect($files)->toHaveCount(5);

    foreach ($files as [$status, $type, $size]) {
        expect($status)->toBe(200)->and($type)->toContain('mp4')->and($size)->toBeLessThan(1_500_000);
    }
});

test('smooth scrolling is on for in-page links, off for reduced motion, and the top link works', function () {
    $page = visit('/')->resize(1440, 900);

    expect($page->script('getComputedStyle(document.documentElement).scrollBehavior'))->toBe('smooth');

    $page->click('a[href="#services"]');
    $page->wait(1.5);

    expect($page->script("Math.round(document.querySelector('#services').getBoundingClientRect().top)"))->toBeLessThanOrEqual(20)
        ->and($page->script("Math.round(document.querySelector('#services').getBoundingClientRect().top)"))->toBeGreaterThanOrEqual(0);

    $page->script('window.scrollTo(0, document.body.scrollHeight)');
    $page->wait(1);
    $page->click('footer a[href="#top"]');
    $page->wait(1.5);

    expect($page->script('window.scrollY'))->toBe(0);

    $still = visit('/', ['reducedMotion' => 'reduce'])->resize(1440, 900);

    expect($still->script('getComputedStyle(document.documentElement).scrollBehavior'))->toBe('auto');
});

test('the phone bar never covers the item that has focus', function (string $path) {
    $page = visit($path)->resize(390, 700);
    $page->script("document.querySelector('[data-offer]')?.remove()");

    $covered = $page->script(<<<'JS'
        async () => {
            document.documentElement.style.scrollBehavior = 'auto';
            const bar = document.querySelector('[aria-label="Quick contact"]').getBoundingClientRect();
            const found = [];
            const items = [...document.querySelectorAll('main a[href], main button, main summary, main video, footer a[href], footer button, footer input')]
                .filter((element) => element.checkVisibility() && !element.closest('.sr-only'));
            for (const item of items) {
                item.focus();
                await new Promise((resolve) => setTimeout(resolve, 30));
                const box = item.getBoundingClientRect();
                // The part of the item that is tall enough to see at once.
                const bottom = Math.min(box.bottom, innerHeight);
                if (box.height < innerHeight - bar.height && bottom > bar.top + 1 && box.top < bar.top) found.push(item.outerHTML.slice(0, 80));
            }
            return found;
        }
    JS);

    expect($covered)->toBe([]);
})->with(['/', '/headlight-polish/']);
