<?php

test('axe finds nothing', function (string $path, int $width) {
    $page = visit($path)->resize($width, 900);

    expect(axeViolations($page))->toBe([]);
})->with(PAGES)->with([390, 1440]);

test('axe finds nothing with the phone menu and the services list open', function () {
    $page = visit('/')->resize(390, 900);

    $page->click('[data-menu-toggle]');
    $page->click('[data-dropdown] > summary');

    expect($page->script("document.querySelector('[data-menu-toggle]').getAttribute('aria-expanded')"))->toBe('true')
        ->and($page->script("document.querySelector('[data-dropdown]').open"))->toBeTrue()
        ->and(axeViolations($page))->toBe([]);
});

test('axe finds nothing with the services dropdown open on a computer', function () {
    $page = visit('/about/')->resize(1440, 900);

    $page->click('[data-dropdown] > summary');

    expect($page->script("document.querySelector('[data-dropdown]').open"))->toBeTrue()
        ->and(axeViolations($page))->toBe([]);
});

// Guards the helper itself: if the WCAG 2.2 rules were off, this would pass axe.
test('the axe check includes the WCAG 2.2 target size rule', function () {
    $page = visit('/');

    $page->script(<<<'JS'
        document.querySelector('main').insertAdjacentHTML('beforeend',
            '<div id="tiny"><button style="width:10px;height:10px;padding:0">a</button><button style="width:10px;height:10px;padding:0">b</button></div>');
        // On screen, so that the check never depends on how far down the page is.
        document.querySelector('#tiny').scrollIntoView({ behavior: 'instant' });
    JS);

    // The section below slides up for half a second once it is in view, and until then covers the test buttons.
    $page->wait(1);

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

test('the phone menu opens by keyboard and Escape closes it', function () {
    $page = visit('/')->resize(390, 900);

    expect($page->script("getComputedStyle(document.querySelector('#main-menu')).display"))->toBe('none');

    $page->script("document.querySelector('[data-menu-toggle]').focus()");
    $page->keys(':focus', 'Enter');

    expect($page->script("getComputedStyle(document.querySelector('#main-menu')).display"))->not->toBe('none');

    $page->keys(':focus', 'Escape');

    expect($page->script("document.querySelector('[data-menu-toggle]').getAttribute('aria-expanded')"))->toBe('false')
        ->and($page->script("document.activeElement.hasAttribute('data-menu-toggle')"))->toBeTrue();
});

test('the services dropdown opens by keyboard and Escape closes it', function () {
    $page = visit('/')->resize(1440, 900);

    $page->script("document.querySelector('summary').focus()");
    $page->keys(':focus', 'Enter');

    expect($page->script("document.querySelector('[data-dropdown]').open"))->toBeTrue();

    $page->keys(':focus', 'Escape');

    expect($page->script("document.querySelector('[data-dropdown]').open"))->toBeFalse()
        ->and($page->script('document.activeElement.tagName'))->toBe('SUMMARY');
});

// WCAG 2.4.11: the fixed phone bar must never cover the item that has focus.
test('the phone bar never hides the focused item', function (string $path) {
    $page = visit($path)->resize(390, 700);

    // With smooth scrolling, focusing an item scrolls to it over a moment; measure after it arrives.
    $hidden = $page->script(<<<'JS'
        () => {
            document.documentElement.style.scrollBehavior = 'auto';
            const bar = document.querySelector('[aria-label="Quick contact"]').getBoundingClientRect();
            return [...document.querySelectorAll('main a, main button, main summary, footer a')]
                .filter((element) => element.checkVisibility())
                .filter((element) => {
                    element.focus();
                    return element.getBoundingClientRect().bottom > bar.top;
                })
                .map((element) => element.outerHTML);
        }
    JS);

    expect($hidden)->toBe([]);
})->with(PAGES);
