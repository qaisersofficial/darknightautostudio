<?php

test('axe finds nothing', function (string $path, int $width) {
    $page = visit($path)->resize($width, 900);

    expect(axeViolations($page))->toBe([]);
})->with(['/', '/no-such-page/'])->with([390, 1440]);

// Guards the helper itself: if the WCAG 2.2 rules were off, this would pass axe.
test('the axe check includes the WCAG 2.2 target size rule', function () {
    $page = visit('/');

    $page->script(<<<'JS'
        document.querySelector('main').insertAdjacentHTML('beforeend',
            '<div><button style="width:10px;height:10px;padding:0">a</button><button style="width:10px;height:10px;padding:0">b</button></div>')
    JS);

    expect(implode("\n", axeViolations($page)))->toContain('target-size');
});

test('the first Tab reaches a skip link that moves to the content', function () {
    $page = visit('/');

    // A bare "body" would be read as text to look for, not as a selector.
    $page->keys('html > body', 'Tab');

    expect($page->script('document.activeElement.textContent.trim()'))->toBe('Skip to main content')
        ->and($page->script('document.activeElement.getBoundingClientRect().height'))->toBeGreaterThanOrEqual(44);

    $page->keys(':focus', 'Enter');

    expect($page->script('document.activeElement.id'))->toBe('main');
});
