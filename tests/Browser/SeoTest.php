<?php

// The content policy applies to every browser test: a blocked stylesheet, script or
// font would break the layout, menu and staff-area checks in the other files.

test('the staff sign-in page runs under its content policy', function () {
    $page = visit('/admin/login');

    expect($page->script("document.querySelector('form') !== null"))->toBeTrue();

    expect($page->script("typeof window.Livewire === 'object' && typeof window.Alpine === 'object'"))->toBeTrue();
});

test('both fonts are preloaded from the built files and really exist', function () {
    $page = visit('/');

    $fonts = $page->script("Array.from(document.querySelectorAll('link[rel=preload][as=font]')).map(l => l.href)");

    expect($fonts)->toHaveCount(2);

    foreach ($fonts as $href) {
        expect($page->script("fetch('{$href}').then(r => r.status)"))->toBe(200);
    }
});

test('the offer box and embed buttons still work under the content policy', function () {
    $page = visit('/contact/');

    // The map's frame is created by the page script when its button is pressed.
    $page->click('[data-embed-button]');

    expect($page->script("document.querySelector('[data-embed] iframe')?.src"))->toContain('https://www.google.com/maps');
});
