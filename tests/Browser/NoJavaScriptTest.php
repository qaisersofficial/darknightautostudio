<?php

test('every page shows its content without JavaScript', function (string $path, string $text) {
    visit($path, ['javaScriptEnabled' => false])->assertSee($text)->assertSee('Call +1 (431) 688-9189');
})->with([
    ['/', 'Bring Back the Brilliance'],
    ['/about/', 'Our Background'],
    ['/contact/', '3 Sandpiper Dr'],
    ['/privacy-policy/', 'Information We Collect'],
    ['/accessibility/', 'How We Test'],
]);

test('the menu is shown in full without JavaScript', function (int $width) {
    $page = visit('/', ['javaScriptEnabled' => false])->resize($width, 900);

    expect($page->script("getComputedStyle(document.querySelector('#main-menu')).display"))->not->toBe('none')
        ->and($page->script("getComputedStyle(document.querySelector('[data-menu-toggle]')).display"))->toBe('none');

    $page->click('[data-dropdown] > summary');

    $page->assertSee('Seat Shampooing')->assertSee('Window Tinting');
})->with([390, 1440]);
