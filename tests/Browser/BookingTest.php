<?php

use App\Models\BookingRequest;
use Illuminate\Support\Carbon;

/** A request saved straight to the database, for the private page checks. */
function savedBooking(array $changes = []): BookingRequest
{
    $token = BookingRequest::newToken();

    return BookingRequest::create(array_merge([
        'reference' => BookingRequest::newReference(),
        'token' => $token,
        'token_hash' => BookingRequest::hashToken($token),
        'name' => 'Jordan Lee',
        'email' => 'jordan@example.com',
        'phone' => '204 555 0100',
        'contact_method' => 'text',
        'service_name' => 'Paint Correction',
        'preferred_date' => Carbon::now('America/Winnipeg')->addDays(3)->toDateString(),
        'preferred_time' => 'morning',
        'vehicle_make' => 'Toyota',
        'message' => 'Swirl marks on the hood.',
        'consented_at' => now(),
    ], $changes));
}

test('axe finds nothing with the form errors open, and the summary has focus', function (int $width) {
    $page = visit('/book-now/')->resize($width, 900);

    $page->click('main button[type="submit"]');
    $page->assertSee('There is a problem with your request');

    expect($page->script("document.activeElement.hasAttribute('data-error-summary')"))->toBeTrue()
        ->and(axeViolations($page))->toBe([]);
})->with([390, 1440]);

test('a link in the error summary moves to its field', function () {
    $page = visit('/book-now/')->resize(390, 900);

    $page->click('main button[type="submit"]');
    $page->click('a[href="#booking-email"]');

    expect($page->script('location.hash'))->toBe('#booking-email');
});

test('axe finds nothing on the private page, with its notice and with errors', function (int $width) {
    $booking = savedBooking();

    $page = visit($booking->privatePath().'?sent=1')->resize($width, 900);
    $page->assertSee('Thank you, we’ve received your request');
    expect(axeViolations($page))->toBe([]);

    $page->click('main button[type="submit"]');
    $page->assertSee('Choose whether to change or cancel this booking.');
    expect(axeViolations($page))->toBe([]);
})->with([390, 1440]);

test('the booking pages have no sideways scrolling', function (int $width) {
    $booking = savedBooking();

    foreach (['/book-now/', $booking->privatePath()] as $path) {
        $page = visit($path)->resize($width, 900);
        $page->click('main button[type="submit"]');
        // Measure the page that comes back once its stylesheet has applied (before that, pictures have their full size).
        $page->wait(1);

        expect($page->script('document.documentElement.scrollWidth - document.documentElement.clientWidth'))->toBe(0);
    }
})->with(WIDTHS);

test('choices and fields are big enough to press, with errors open', function () {
    $page = visit('/book-now/')->resize(320, 900);
    $page->click('main button[type="submit"]');
    // Measure the page that comes back, once it is there.
    $page->assertSee('There is a problem with your request');

    $small = $page->script(<<<'JS'
        () => [...document.querySelectorAll('main a, main button, main input, main select, main textarea')]
            .filter((element) => element.checkVisibility())
            .map((element) => element.matches('[type=radio], [type=checkbox]') ? element.closest('label') : element)
            .filter((element) => {
                const box = element.getBoundingClientRect();
                // To a hundredth of a pixel: while a section slides up, the browser can
                // report a 44 pixel link as 43.9998.
                return [box.width, box.height].some((size) => Math.round(size * 100) < 4400);
            })
            .map((element) => element.outerHTML)
    JS);

    expect($small)->toBe([]);
});

test('the booking page header, content and footer line up', function (int $width) {
    $page = visit('/book-now/')->resize($width, 900);

    $lefts = $page->script(<<<'JS'
        () => ['header [data-brand]', 'main h1', 'footer [data-brand]'].map((selector) => Math.round(document.querySelector(selector).getBoundingClientRect().left))
    JS);

    expect(array_unique($lefts))->toHaveCount(1);
})->with(WIDTHS);

test('a booking can be sent, with the service from the link already chosen', function () {
    $page = visit('/book-now/?service=headlight-polish');

    expect($page->script("document.querySelector('#booking-service').value"))->toBe('headlight-polish');

    $page->fill('#booking-name', 'Jordan Lee')
        ->fill('#booking-email', 'jordan@example.com')
        ->click('#booking-contact_method-email')
        ->fill('#booking-preferred_date', Carbon::now('America/Winnipeg')->addDays(5)->toDateString())
        ->click('#booking-preferred_time-afternoon')
        ->click('#booking-consent')
        ->click('main button[type="submit"]')
        ->assertSee('Thank you, we’ve received your request')
        ->assertSee('Headlight Polish');

    expect(BookingRequest::query()->sole()->service_name)->toBe('Headlight Polish');
});
