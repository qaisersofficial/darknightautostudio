<?php

test('there is no sideways scrolling', function (string $path, int $width) {
    $page = visit($path)->resize($width, 900);

    expect($page->script('document.documentElement.scrollWidth - document.documentElement.clientWidth'))->toBe(0);
})->with(['/', '/no-such-page/'])->with(WIDTHS);

test('the header, content and footer text line up', function (int $width) {
    $page = visit('/')->resize($width, 900);

    $lefts = $page->script(<<<'JS'
        () => ['header p', 'main h1', 'footer p'].map((selector) => document.querySelector(selector).getBoundingClientRect().left)
    JS);

    expect(array_unique($lefts))->toHaveCount(1);
})->with(WIDTHS);

test('links and buttons are at least 44 by 44 pixels', function (string $path) {
    $page = visit($path)->resize(320, 900);

    $small = $page->script(<<<'JS'
        () => [...document.querySelectorAll('a, button, input, select, textarea, summary')]
            .filter((element) => !element.closest('.sr-only') && !element.classList.contains('sr-only'))
            .filter((element) => {
                const box = element.getBoundingClientRect();
                return box.width < 44 || box.height < 44;
            })
            .map((element) => element.outerHTML)
    JS);

    expect($small)->toBe([]);
})->with(['/', '/no-such-page/']);
