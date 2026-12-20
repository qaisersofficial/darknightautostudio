<?php

use App\Models\Page;
use App\Models\Service;
use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;

// Signing in needs a session that lasts from one request to the next.
beforeEach(fn () => config(['session.driver' => 'database']));

test('axe finds nothing on the sign-in page', function (int $width) {
    $page = visit('/admin/login')->resize($width, 900)->assertSee('Sign in');

    expect(axeViolations($page))->toBe([]);
})->with([390, 1440]);

test('a new account signs in and is asked to set up two-factor login', function () {
    $user = User::factory()->create(['email' => 'owner@example.com']);

    $page = visit('/admin/login')->resize(390, 900);
    $page->fill('#form\.email', $user->email)->fill('#form\.password', 'password')->click('form button[type="submit"]');
    $page->wait(2)->assertPathContains('multi-factor-authentication');
    $page->assertPresent('h1.fi-simple-header-heading');

    expect(axeViolations($page))->toBe([]);
});

test('staff sign in with a code from their app', function () {
    $user = staff();

    $page = visit('/admin/login');
    $page->fill('#form\.email', $user->email)->fill('#form\.password', 'password')->click('form button[type="submit"]');
    $page->assertSee('authenticator');

    expect(axeViolations($page))->toBe([]);

    $code = app(AppAuthentication::class)->getCurrentCode($user);
    // The form sends itself once the last digit is in.
    $page->fill('input[autocomplete="one-time-code"]', $code);

    // Let the redirect finish before looking at the next screen.
    $page->wait(2)->assertPathContains('/admin/bookings');
});

test('axe finds nothing on the admin screens', function (string $path, int $width) {
    $this->actingAs(staff());
    makeBooking(['email_error' => 'BookingReceived: refused', 'customer_request' => 'change']);

    $path = str_replace(
        ['{home}', '{service}'],
        [(string) Page::query()->where('slug', 'home')->value('id'), (string) Service::query()->where('slug', 'interior-detailing')->value('id')],
        $path,
    );

    $page = visit($path)->resize($width, 900);
    $page->assertPresent('h1.fi-header-heading');

    expect(axeViolations($page))->toBe([]);
})->with([
    '/admin/bookings', '/admin/services', '/admin/services/create', '/admin/services/{service}/edit',
    '/admin/pages', '/admin/pages/{home}/edit', '/admin/reviews', '/admin/settings', '/admin/staff', '/admin/profile',
])->with([390, 1440]);

test('axe finds nothing on a booking and on its confirm box', function (int $width) {
    $this->actingAs(staff());
    $booking = makeBooking(['email_error' => 'BookingReceived: refused', 'customer_request' => 'change']);

    $page = visit('/admin/bookings/'.$booking->id)->resize($width, 900);
    $page->assertSee($booking->reference);

    expect(axeViolations($page))->toBe([]);

    $page->press('Confirm')->assertSee('Confirm and email');
    // The box fades in; colours are only final once it has.
    $page->wait(1);

    expect(axeViolations($page))->toBe([]);
})->with([390, 1440]);
