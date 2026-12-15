<?php

test('every page shows its content without JavaScript', function (string $path, string $text) {
    visit($path, ['javaScriptEnabled' => false])->assertSee($text)->assertSee('Call +1 (431) 688-9189');
})->with([
    ['/', 'Bring Back the Brilliance'],
    ['/about/', 'Our Background'],
    ['/contact/', '3 Sandpiper Dr'],
    ['/privacy-policy/', 'Information We Collect'],
    ['/accessibility/', 'How We Test'],
    ['/interior-detailing/', 'Interior Detailing FAQ'],
    ['/seat-shampooing/', 'Seat Shampooing FAQ'],
    ['/steam-cleaning/', 'Steam Cleaning FAQ'],
    ['/exterior-detailing/', 'Exterior Detailing FAQ'],
    ['/clay-bar-treatment/', 'Clay Bar Treatment FAQ'],
    ['/full-body-wash/', 'Full Body Wash FAQ'],
    ['/wheel-washing/', 'Wheel Washing FAQ'],
    ['/exhaust-tip-polishing/', 'Exhaust Tip Polishing FAQ'],
    ['/headlight-polish/', 'Headlight Polish FAQ'],
    ['/engine-detailing/', 'Engine Detailing FAQ'],
    ['/paint-correction/', 'Paint Correction FAQ'],
    ['/window-tinting/', 'Window Tinting FAQ'],
]);

test('the menu is shown in full without JavaScript', function (int $width) {
    $page = visit('/', ['javaScriptEnabled' => false])->resize($width, 900);

    expect($page->script("getComputedStyle(document.querySelector('#main-menu')).display"))->not->toBe('none')
        ->and($page->script("getComputedStyle(document.querySelector('[data-menu-toggle]')).display"))->toBe('none');

    $page->click('[data-dropdown] > summary');

    $page->assertSee('Seat Shampooing')->assertSee('Window Tinting');
})->with([390, 1440]);
