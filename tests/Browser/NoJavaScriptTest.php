<?php

use App\Models\AccessibilityFeedback;
use App\Models\BookingRequest;
use App\Models\Subscriber;
use Illuminate\Support\Carbon;

test('every page shows its content without JavaScript', function (string $path, string $text) {
    visit($path, ['javaScriptEnabled' => false, 'reducedMotion' => 'reduce'])->assertSee($text)->assertSee('Call +1 (431) 688-9189');
})->with([
    ['/', 'Bring Back the Brilliance'],
    ['/about/', 'Our Background'],
    ['/contact/', '3 Sandpiper Dr'],
    ['/privacy-policy/', 'Information We Collect'],
    ['/accessibility/', 'How We Test'],
    ['/book-now/', 'Book Your Detail'],
    ['/diy-blog/', 'Latest Articles'],
    ['/category/winter/', 'Winter Articles'],
    ['/subscribe/', 'Your Email Address'],
    ['/search/', 'Search words'],
    ['/protect-car-paint-winnipeg-winter/', 'Why Manitoba Winters Are Brutal on Vehicle Paint'],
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
    $page = visit('/', ['javaScriptEnabled' => false, 'reducedMotion' => 'reduce'])->resize($width, 900);

    expect($page->script("getComputedStyle(document.querySelector('#main-menu')).display"))->not->toBe('none')
        ->and($page->script("getComputedStyle(document.querySelector('[data-menu-toggle]')).display"))->toBe('none');

    $page->click('[data-dropdown] > summary');

    $page->assertSee('Seat Shampooing')->assertSee('Window Tinting');
})->with([390, 1440]);

test('a booking can be sent without JavaScript, and errors keep what was typed', function () {
    $page = visit('/book-now/?service=paint-correction', ['javaScriptEnabled' => false, 'reducedMotion' => 'reduce']);

    $page->fill('#booking-name', 'Jordan Lee')
        ->fill('#booking-email', 'jordan@example.com')
        ->click('#booking-contact_method-email')
        ->click('main button[type="submit"]')
        ->assertSee('There is a problem with your request')
        ->assertSee('Tick the box to agree');

    expect($page->script("document.querySelector('#booking-name').value"))->toBe('Jordan Lee')
        ->and($page->script("document.querySelector('#booking-service').value"))->toBe('paint-correction');

    $page->fill('#booking-preferred_date', Carbon::now('America/Winnipeg')->addDays(2)->toDateString())
        ->click('#booking-preferred_time-flexible')
        ->click('#booking-consent')
        ->click('main button[type="submit"]')
        ->assertSee('Thank you, we’ve received your request');

    expect(BookingRequest::query()->count())->toBe(1);
});

test('signing up works without JavaScript, with errors first', function () {
    $page = visit('/subscribe/', ['javaScriptEnabled' => false, 'reducedMotion' => 'reduce']);

    $page->fill('#subscribe-email', 'sam@example.com')->click('main button[type="submit"]')
        ->assertSee('There is a problem with your sign-up')->assertSee('Tick the box to agree to receive emails.');

    expect($page->script("document.querySelector('#subscribe-email').value"))->toBe('sam@example.com');

    $page->click('#subscribe-consent')->click('main button[type="submit"]')->assertSee('Check Your Email');

    expect(Subscriber::query()->where('email', 'sam@example.com')->value('status'))->toBe('pending');
});

test('feedback can be sent without JavaScript', function () {
    $page = visit('/accessibility/', ['javaScriptEnabled' => false, 'reducedMotion' => 'reduce']);

    $page->fill('#feedback-message', 'The text is small.')->click('#feedback-consent')->click('#feedback button[type="submit"]')
        ->assertSee('Thank You, We Have Your Message');

    expect(AccessibilityFeedback::query()->count())->toBe(1);
});

test('the offer box, the buttons for other companies\' content, and the slide-up stay out of the way without JavaScript', function () {
    $page = visit('/', ['javaScriptEnabled' => false, 'reducedMotion' => 'reduce']);

    expect($page->script("document.querySelector('[data-offer]').hidden"))->toBeTrue()
        ->and($page->script("[...document.querySelectorAll('[data-embed-button]')].every((b) => !b.checkVisibility())"))->toBeTrue()
        ->and($page->script("document.querySelectorAll('.rise').length"))->toBe(0);
    $page->assertSee('See this post on Instagram')->assertSee('Offers and News');
    // The videos need no script: they have their own controls and are not started by one.
    expect($page->script("[...document.querySelectorAll('video')].every((video) => video.controls && video.paused)"))->toBeTrue();
});
