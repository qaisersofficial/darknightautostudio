<?php

use App\Models\BookingRequest;
use Illuminate\Support\Carbon;

test('every page shows its content without JavaScript', function (string $path, string $text) {
    visit($path, ['javaScriptEnabled' => false])->assertSee($text)->assertSee('Call +1 (431) 688-9189');
})->with([
    ['/', 'Bring Back the Brilliance'],
    ['/about/', 'Our Background'],
    ['/contact/', '3 Sandpiper Dr'],
    ['/privacy-policy/', 'Information We Collect'],
    ['/accessibility/', 'How We Test'],
    ['/book-now/', 'Book Your Detail'],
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

test('a booking can be sent without JavaScript, and errors keep what was typed', function () {
    $page = visit('/book-now/?service=paint-correction', ['javaScriptEnabled' => false]);

    $page->fill('#booking-name', 'Jordan Lee')
        ->fill('#booking-email', 'jordan@example.com')
        ->click('#booking-contact_method-email')
        ->click('button[type="submit"]')
        ->assertSee('There is a problem with your request')
        ->assertSee('Tick the box to agree');

    expect($page->script("document.querySelector('#booking-name').value"))->toBe('Jordan Lee')
        ->and($page->script("document.querySelector('#booking-service').value"))->toBe('paint-correction');

    $page->fill('#booking-preferred_date', Carbon::now('America/Winnipeg')->addDays(2)->toDateString())
        ->click('#booking-preferred_time-flexible')
        ->click('#booking-consent')
        ->click('button[type="submit"]')
        ->assertSee('Thank you, we’ve received your request');

    expect(BookingRequest::query()->count())->toBe(1);
});
