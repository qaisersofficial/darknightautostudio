<?php

use App\Models\AccessibilityFeedback;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Models\Subscriber;
use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Support\Facades\Storage;

/** A subscriber of each kind and a message, so that the tables have rows. */
function marketingRows(): void
{
    foreach (['pending', 'confirmed', 'unsubscribed'] as $status) {
        $token = Subscriber::newToken();
        Subscriber::create(['email' => $status.'@example.com', 'status' => $status, 'token' => $token, 'token_hash' => Subscriber::hashToken($token), 'consented_at' => now()]);
    }

    AccessibilityFeedback::create(['name' => 'Pat', 'contact' => 'pat@example.com', 'message' => 'The menu is hard to use.']);
}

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
    $page->wait(2)->assertSee('Needs action');
});

test('axe finds nothing on the admin screens', function (string $path, int $width) {
    $this->actingAs(staff());
    makeBooking(['email_error' => 'BookingReceived: refused', 'customer_request' => 'change']);
    marketingRows();

    $path = str_replace(
        ['{home}', '{service}', '{post}'],
        [(string) Page::query()->where('slug', 'home')->value('id'), (string) Service::query()->where('slug', 'interior-detailing')->value('id'), (string) Post::query()->value('id')],
        $path,
    );

    $page = visit($path)->resize($width, 900);
    $page->assertPresent('h1.fi-header-heading');

    expect(axeViolations($page))->toBe([]);
})->with([
    '/admin/bookings', '/admin/bookings/create', '/admin/services', '/admin/services/create', '/admin/services/{service}/edit',
    '/admin/pages', '/admin/pages/{home}/edit', '/admin/reviews', '/admin/settings', '/admin/staff', '/admin/profile',
    '/admin/posts', '/admin/posts/create', '/admin/posts/{post}/edit', '/admin/categories', '/admin/instagram', '/admin/subscribers', '/admin/accessibility-feedback',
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

test('axe finds nothing on the to-do page', function (int $width) {
    $this->actingAs(staff());
    makeBooking(['customer_request' => 'cancel', 'customer_requested_at' => now()]);
    makeBooking(['status' => 'confirmed', 'confirmed_for' => now('America/Winnipeg')->addDay()->setTime(22, 46)->utc()]);

    $page = visit('/admin')->resize($width, 900);
    $page->assertSee('Needs action')->assertSee('outside usual working hours');

    expect(axeViolations($page))->toBe([])
        ->and($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();
})->with([320, 390, 1440]);

test('axe finds nothing on a booking with a history, a warning and the email menu open', function (int $width) {
    $this->actingAs(staff());
    $booking = makeBooking([
        'status' => 'confirmed', 'confirmed_for' => now('America/Winnipeg')->addDay()->setTime(22, 46)->utc(),
        'email_error' => 'BookingReceived: refused', 'studio_emailed_at' => now(),
    ]);
    makeBooking(['status' => 'completed']);

    $page = visit('/admin/bookings/'.$booking->id)->resize($width, 900);
    $page->assertSee('Same customer')->assertSee('Check the time');

    expect(axeViolations($page))->toBe([]);

    $page->press('Emails')->assertSee('Send unsent emails');
    $page->wait(1);

    expect(axeViolations($page))->toBe([]);
})->with([390, 1440]);

test('a photo chosen on the profile page becomes the avatar', function (int $width) {
    // Under test, Livewire holds uploads on a disk that only a fake provides.
    Storage::fake('tmp-for-tests');
    $user = staff();
    $this->actingAs($user);
    $file = storage_path('framework/testing-avatar.png');
    $image = imagecreatetruecolor(800, 600);
    imagefill($image, 0, 0, (int) imagecolorallocate($image, 188, 82, 52));
    imagepng($image, $file);

    $page = visit('/admin/profile')->resize($width, 900);
    $page->attach('input[type="file"]', $file);
    $page->wait(3);
    unlink($file);

    expect(axeViolations($page))->toBe([]);

    $page->press('Save changes')->wait(3);
    $page->assertPresent('img[alt="Your current photo"]');

    expect($user->refresh()->avatar)->not->toBeNull()
        ->and(axeViolations($page))->toBe([]);

})->with([390, 1440]);

test('axe finds nothing in the pop-up forms of the marketing screens', function (string $path, string $button, int $width) {
    $this->actingAs(staff());
    marketingRows();

    $page = visit($path)->resize($width, 900);
    $page->assertPresent('h1.fi-header-heading');
    $page->click($button)->wait(1);

    expect(axeViolations($page))->toBe([]);
})->with([
    ['/admin/instagram', 'button:has-text("Add a post")'],
    ['/admin/categories', 'button:has-text("New category")'],
    ['/admin/accessibility-feedback', 'button:has-text("Open and record action") >> nth=0'],
])->with([390, 1440]);
