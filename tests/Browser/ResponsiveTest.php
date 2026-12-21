<?php

test('there is no sideways scrolling', function (string $path, int $width) {
    $page = visit($path)->resize($width, 900);

    expect($page->script('document.documentElement.scrollWidth - document.documentElement.clientWidth'))->toBe(0);
})->with(PAGES)->with(WIDTHS);

test('there is no sideways scrolling with the menus open', function (int $width) {
    $page = visit('/')->resize($width, 900);

    if ($width < 1024) {
        $page->click('[data-menu-toggle]');
    }
    $page->click('[data-dropdown] > summary');

    expect($page->script('document.documentElement.scrollWidth - document.documentElement.clientWidth'))->toBe(0);
})->with(WIDTHS);

test('the header, content and footer text line up', function (string $path, int $width) {
    $page = visit($path)->resize($width, 900);

    $lefts = $page->script(<<<'JS'
        () => ['header [data-brand]', 'main h1', 'footer [data-brand]'].map((selector) => Math.round(document.querySelector(selector).getBoundingClientRect().left))
    JS);

    expect(array_unique($lefts))->toHaveCount(1);
})->with(['/', '/contact/', '/interior-detailing/', '/seat-shampooing/'])->with(WIDTHS);

test('the phone bar shows on phones only', function (int $width, bool $shown) {
    $page = visit('/')->resize($width, 900);

    expect($page->script("document.querySelector('[aria-label=\"Quick contact\"]').checkVisibility()"))->toBe($shown);
})->with([[390, true], [768, false]]);

// Links inside running text are exempt in WCAG 2.5.8, so text written in the
// admin (".prose") is left out.
test('links and buttons are at least 44 by 44 pixels', function (string $path) {
    $page = visit($path)->resize(320, 900);

    $page->click('[data-menu-toggle]');
    $page->click('[data-dropdown] > summary');

    $small = $page->script(<<<'JS'
        () => [...document.querySelectorAll('a, button, input, select, textarea, summary')]
            .filter((element) => element.checkVisibility())
            .filter((element) => !element.closest('.sr-only, .prose') && !element.classList.contains('sr-only'))
            .filter((element) => {
                // A radio button or tick box is pressed through its whole label.
                const target = element.matches('[type=radio], [type=checkbox]') && element.closest('label') ? element.closest('label') : element;
                const box = target.getBoundingClientRect();
                // To a hundredth of a pixel: while a section slides up, the browser can
                // report a 44 pixel link as 43.9998.
                return [box.width, box.height].some((size) => Math.round(size * 100) < 4400);
            })
            .map((element) => element.outerHTML)
    JS);

    expect($small)->toBe([]);
})->with(PAGES);
