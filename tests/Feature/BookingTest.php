<?php

use App\Mail\BookingAlert;
use App\Mail\BookingChangeRequested;
use App\Mail\BookingReceived;
use App\Models\BookingRequest;
use App\Models\Page;
use App\Models\Service;
use App\Models\Setting;
use Database\Seeders\ContentSeeder;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    $this->withoutVite();
    Mail::fake();
});

/** @return array<string, string> a request that passes every check */
function booking(array $changes = []): array
{
    return array_merge([
        'name' => 'Jordan Lee',
        'email' => 'jordan@example.com',
        'contact_method' => 'text',
        'phone' => '204 555 0100',
        'service' => 'paint-correction',
        'preferred_date' => Carbon::now('America/Winnipeg')->addDays(3)->toDateString(),
        'preferred_time' => 'morning',
        'vehicle_year' => '2019',
        'vehicle_make' => 'Toyota',
        'vehicle_model' => 'RAV4',
        'message' => 'Swirl marks on the hood.',
        'consent' => '1',
        'website' => '',
    ], $changes);
}

function bookingToken(BookingRequest $booking): string
{
    return $booking->token;
}

test('the booking page has one H1, its own title and every field labelled', function () {
    $html = $this->get('/book-now/')->assertOk()
        ->assertSee('<title>Book Car Detailing in Winnipeg | Dark Knight Auto Studio</title>', escape: false)
        ->assertSee('action="/book-now/"', escape: false)
        ->getContent();

    expect(substr_count($html, '<h1'))->toBe(1);

    preg_match_all('~<(?:input|select|textarea)[^>]*\bid="([^"]+)"~', $html, $fields);

    foreach ($fields[1] as $id) {
        expect($html)->toContain('for="'.$id.'"');
    }
    expect($fields[1])->toContain('booking-name', 'booking-email', 'booking-phone', 'booking-service', 'booking-preferred_date', 'booking-consent');
});

test('the service from the page the visitor came from is chosen', function () {
    $this->get('/book-now/?service=paint-correction')->assertOk()
        ->assertSee('<option value="paint-correction" selected>', escape: false);
});

test('an unknown service in the address is ignored', function () {
    $this->get('/book-now/?service=%22%3E%3Cscript%3E')->assertOk()
        ->assertDontSee('<script>"', escape: false)
        ->assertDontSee('selected>', escape: false);
});

test('the booking page sets no cookies, also after sending', function () {
    $this->get('/book-now/')->assertHeaderMissing('Set-Cookie');
    $this->post('/book-now/', booking())->assertHeaderMissing('Set-Cookie');
    $this->post('/book-now/', booking(['name' => '']))->assertHeaderMissing('Set-Cookie');
});

test('a valid request is saved, both emails are sent and the private page opens', function () {
    $response = $this->post('/book-now/', booking());

    $booking = BookingRequest::query()->sole();
    $response->assertStatus(303)->assertHeader('Location', '/book-now/request/'.bookingToken($booking).'/?sent=1');

    expect($booking->reference)->toMatch('/^DK-[2-9A-HJ-KM-NP-Z]{5}$/')
        ->and($booking->service_name)->toBe('Paint Correction')
        ->and($booking->service_id)->toBe(Service::query()->where('slug', 'paint-correction')->value('id'))
        ->and($booking->status)->toBe('new')
        ->and($booking->vehicle())->toBe('2019 Toyota RAV4')
        ->and($booking->consented_at)->not->toBeNull()
        ->and($booking->customer_emailed_at)->not->toBeNull()
        ->and($booking->studio_emailed_at)->not->toBeNull()
        ->and($booking->email_error)->toBeNull()
        ->and($booking->getRawOriginal('token'))->not->toBe($booking->token);

    Mail::assertSent(BookingReceived::class, fn ($mail) => $mail->hasTo('jordan@example.com') && $mail->hasReplyTo('qaisers.official@gmail.com'));
    Mail::assertSent(BookingAlert::class, fn ($mail) => $mail->hasTo('qaisers.official@gmail.com') && $mail->hasReplyTo('jordan@example.com'));
    Mail::assertSentCount(2);

    $this->get('/book-now/request/'.bookingToken($booking).'/?sent=1')->assertOk()
        ->assertSee($booking->reference)
        ->assertSee('Thank you, we’ve received your request')
        ->assertSee('A copy is on its way to jordan@example.com.')
        ->assertSee('Waiting for us to confirm')
        ->assertSee('Swirl marks on the hood.');
});

test('booking alerts fall back to the public email when no booking inbox is set', function () {
    Setting::query()->firstOrFail()->update(['booking_email' => null]);

    $this->post('/book-now/', booking());

    Mail::assertSent(BookingAlert::class, fn ($mail) => $mail->hasTo('info@darkknightautostudio.ca'));
});

test('booking alerts go to the booking inbox when one is set', function () {
    Setting::query()->firstOrFail()->update(['booking_email' => 'bookings@example.com']);

    $this->post('/book-now/', booking());

    Mail::assertSent(BookingAlert::class, fn ($mail) => $mail->hasTo('bookings@example.com'));
});

test('the emails say what was asked for and link to the private page on the site address', function () {
    config(['app.url' => 'https://darknightautostudio.onrender.com']);

    $this->post('/book-now/', booking(), ['Host' => 'evil.example']);
    $booking = BookingRequest::query()->sole();

    $customer = new BookingReceived($booking, Page::query()->where('slug', 'book-now')->firstOrFail(), Setting::current());
    $customer->assertHasSubject('We’ve received your booking request '.$booking->reference);
    $customer->assertSeeInHtml('https://darknightautostudio.onrender.com/book-now/request/'.$booking->token.'/', false);
    $customer->assertSeeInText('https://darknightautostudio.onrender.com/book-now/request/'.$booking->token.'/');
    $customer->assertDontSeeInHtml('evil.example');
    $customer->assertSeeInText('We’ll reply by text message');
    $customer->assertSeeInText('Paint Correction');

    $alert = new BookingAlert($booking, Page::query()->where('slug', 'book-now')->firstOrFail(), Setting::current());
    $alert->assertSeeInHtml('https://wa.me/12045550100', false);
    $alert->assertSeeInHtml('tel:+12045550100', false);
    $alert->assertSeeInText('jordan@example.com');
    $alert->assertDontSeeInHtml($booking->token);
});

test('missing answers are listed in a summary and beside each field', function () {
    $html = $this->post('/book-now/', [])->assertStatus(422)->getContent();

    expect($html)
        ->toContain('<title>Error: Book Car Detailing in Winnipeg')
        ->toContain('data-error-summary')
        ->toContain('autofocus')
        ->toContain('There is a problem with your request')
        ->toContain('href="#booking-name">Enter your name.</a>')
        ->toContain('href="#booking-contact_method-email">Choose how we should contact you.</a>')
        ->toContain('href="#booking-preferred_time-morning">')
        ->toContain('id="name-error"')
        ->toContain('aria-describedby="name-error"')
        ->toContain('aria-invalid="true"')
        ->toContain('Tick the box to agree');

    expect(BookingRequest::query()->count())->toBe(0);
});

test('typed answers are kept when there is an error', function () {
    $this->post('/book-now/', booking(['email' => 'not an email']))->assertStatus(422)
        ->assertSee('Enter an email address like name@example.com.')
        ->assertSee('value="Jordan Lee"', escape: false)
        ->assertSee('value="not an email"', escape: false)
        ->assertSee('<option value="paint-correction" selected>', escape: false)
        ->assertSee('value="morning" checked', escape: false)
        ->assertSee('value="text" checked', escape: false)
        ->assertSee('Swirl marks on the hood.</textarea>', escape: false)
        ->assertSee('name="consent" type="checkbox" value="1" checked', escape: false);
});

test('a phone number is needed unless the visitor chooses email', function () {
    $this->post('/book-now/', booking(['phone' => '']))->assertStatus(422)
        ->assertSee('Enter a phone number, or choose email as the way to contact you.');

    $this->post('/book-now/', booking(['phone' => '', 'contact_method' => 'email']))->assertStatus(303);

    expect(BookingRequest::query()->sole()->phone)->toBeNull();
});

test('a phone number must have 10 to 15 digits', function (string $phone, bool $valid) {
    $response = $this->post('/book-now/', booking(['phone' => $phone]));

    $valid ? $response->assertStatus(303) : $response->assertStatus(422)->assertSee('Enter a phone number with 10 to 15 digits');
})->with([
    ['204 555 0100', true],
    ['+1 (204) 555-0100', true],
    ['555 0100', false],
    ['call me', false],
]);

test('the day must be from today to 90 days ahead, in Winnipeg time', function (int $days, ?string $error) {
    $date = Carbon::now('America/Winnipeg')->addDays($days)->toDateString();
    $response = $this->post('/book-now/', booking(['preferred_date' => $date]));

    $error === null ? $response->assertStatus(303) : $response->assertStatus(422)->assertSee($error);
})->with([
    [0, null],
    [90, null],
    [-1, 'Choose a day from today onwards.'],
    [91, 'Choose a day within the next 90 days.'],
]);

test('a day that is not a real date is refused', function () {
    $this->post('/book-now/', booking(['preferred_date' => '2027-02-30']))->assertStatus(422)
        ->assertSee('Enter a real date, for example 2027-01-15.');
});

test('consent is required', function () {
    $this->post('/book-now/', booking(['consent' => '']))->assertStatus(422)
        ->assertSee('Tick the box to agree, so we can use your details to reply.');
});

test('choices must be ones the form offers', function (string $field, string $value) {
    $this->post('/book-now/', booking([$field => $value]))->assertStatus(422);
})->with([
    ['service', 'free-car'],
    ['preferred_time', 'midnight'],
    ['contact_method', 'pigeon'],
    ['vehicle_year', '19'],
    ['vehicle_year', '3000'],
]);

test('"not sure yet" can be booked', function () {
    $this->post('/book-now/', booking(['service' => 'not-sure']))->assertStatus(303);

    expect(BookingRequest::query()->sole())
        ->service_id->toBeNull()
        ->service_name->toBe('Not sure yet, please advise');
});

test('optional answers can be left empty', function () {
    $this->post('/book-now/', booking(['vehicle_year' => '', 'vehicle_make' => '', 'vehicle_model' => '', 'message' => '']))->assertStatus(303);

    expect(BookingRequest::query()->sole())
        ->vehicle_year->toBeNull()
        ->message->toBeNull();
});

test('a robot that fills in the trap field saves nothing', function () {
    $this->post('/book-now/', booking(['website' => 'https://spam.example']))->assertStatus(422)
        ->assertSee('We couldn’t send your request.');

    expect(BookingRequest::query()->count())->toBe(0);
    Mail::assertNothingSent();
});

test('posts from other sites are refused', function (array $headers) {
    $this->post('/book-now/', booking(), $headers)->assertForbidden();

    expect(BookingRequest::query()->count())->toBe(0);
})->with([
    'another site' => [['Sec-Fetch-Site' => 'cross-site']],
    'another app on onrender.com' => [['Sec-Fetch-Site' => 'same-site']],
    'an older browser on another site' => [['Origin' => 'https://evil.example']],
    'a sandboxed frame' => [['Origin' => 'null']],
]);

test('posts from this site are accepted', function (array $headers) {
    $this->post('/book-now/', booking(), $headers)->assertStatus(303);
})->with([
    'a modern browser' => [['Sec-Fetch-Site' => 'same-origin']],
    'an older browser' => [fn () => ['Origin' => rtrim(config('app.url'), '/')]],
]);

test('a double click makes one request and one set of emails', function () {
    $first = $this->post('/book-now/', booking());
    $second = $this->post('/book-now/', booking(['email' => 'JORDAN@example.com']));

    expect(BookingRequest::query()->count())->toBe(1)
        ->and($second->headers->get('Location'))->toBe($first->headers->get('Location'));
    Mail::assertSentCount(2);
});

test('a different request from the same person is saved separately', function () {
    $this->post('/book-now/', booking());
    $this->post('/book-now/', booking(['service' => 'window-tinting']));

    expect(BookingRequest::query()->count())->toBe(2);
});

test('a failed email still keeps the booking', function () {
    config([
        'mail.mailers.broken' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 1],
        'mail.default' => 'broken',
    ]);
    Mail::swap(new MailManager(app()));

    $this->post('/book-now/', booking())->assertStatus(303);

    $booking = BookingRequest::query()->sole();
    expect($booking->customer_emailed_at)->toBeNull()
        ->and($booking->studio_emailed_at)->toBeNull()
        ->and($booking->email_error)->toContain('BookingReceived');

    $this->get($booking->privatePath().'?sent=1')->assertOk()
        ->assertSee('Thank you, we’ve received your request')
        ->assertDontSee('A copy is on its way');
});

test('without a Resend key, emails are skipped and the booking is kept', function () {
    config(['mail.default' => 'resend', 'services.resend.key' => null]);

    $this->post('/book-now/', booking())->assertStatus(303);

    expect(BookingRequest::query()->sole()->email_error)->toContain('RESEND_API_KEY');
    Mail::assertNothingSent();
});

test('too many requests from one visitor are refused, keeping what was typed', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->post('/book-now/', booking(['preferred_time' => BookingRequest::TIMES[$i % 4], 'email' => "person{$i}@example.com"]))->assertStatus(303);
    }

    $this->post('/book-now/', booking(['email' => 'sixth@example.com']))->assertStatus(429)
        ->assertSee('Too many requests have come from your connection. Please wait 10 minutes')
        ->assertSee('value="sixth@example.com"', escape: false);

    expect(BookingRequest::query()->count())->toBe(5);
});

test('mistakes do not count towards the limit', function () {
    for ($i = 0; $i < 8; $i++) {
        $this->post('/book-now/', booking(['name' => '']))->assertStatus(422);
    }

    $this->post('/book-now/', booking())->assertStatus(303);
});

test('the overall daily limit protects the free email allowance', function () {
    RateLimiter::increment('booking:everyone-day', 86400, 45);

    $this->post('/book-now/', booking())->assertStatus(429);
});

test('the private page needs the exact token', function () {
    $this->post('/book-now/', booking());

    $this->get('/book-now/request/'.str_repeat('a', 40).'/')->assertNotFound();
    $this->get('/book-now/request/short/')->assertNotFound();
});

test('the private page is never cached or indexed and leaks no address', function () {
    config(['site.cache_pages' => true, 'site.indexable' => true]);
    $this->post('/book-now/', booking());
    $booking = BookingRequest::query()->sole();

    $response = $this->get($booking->privatePath())->assertOk()
        ->assertSee('<meta name="robots" content="noindex, nofollow">', escape: false)
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('Referrer-Policy', 'no-referrer');

    expect($response->headers->get('Cache-Control'))->toContain('no-store');

    $booking->update(['status' => 'confirmed', 'confirmed_for' => '2027-01-15 15:00:00']);

    $this->get($booking->privatePath())->assertSee('Confirmed')->assertSee('Booked for Friday, January 15, 2027');
});

test('opening the private link changes nothing', function () {
    $this->post('/book-now/', booking());
    $booking = BookingRequest::query()->sole();
    $before = $booking->fresh()->toArray();

    $this->get($booking->privatePath())->assertOk();

    expect($booking->fresh()->toArray())->toBe($before);
});

test('the customer can ask to change a booking, and the studio is told', function () {
    $this->post('/book-now/', booking());
    $booking = BookingRequest::query()->sole();

    $this->post($booking->privatePath(), ['action' => 'change', 'message' => 'Can we do Saturday?'])
        ->assertStatus(303)
        ->assertHeader('Location', $booking->privatePath().'?asked=1');

    expect($booking->fresh())
        ->customer_request->toBe('change')
        ->customer_request_message->toBe('Can we do Saturday?')
        ->status->toBe('new');

    Mail::assertSent(BookingChangeRequested::class, fn ($mail) => $mail->hasTo('qaisers.official@gmail.com')
        && $mail->envelope()->subject === 'Change requested for booking '.$booking->reference);

    $this->get($booking->privatePath().'?asked=1')
        ->assertSee('Your message was sent')
        ->assertSee('You’ve already asked us to change this booking.');
});

test('the customer can ask to cancel without a message', function () {
    $this->post('/book-now/', booking());
    $booking = BookingRequest::query()->sole();

    $this->post($booking->privatePath(), ['action' => 'cancel'])->assertStatus(303);

    expect($booking->fresh()->customer_request)->toBe('cancel');
    Mail::assertSent(BookingChangeRequested::class, fn ($mail) => str_starts_with($mail->envelope()->subject, 'Cancellation requested'));
});

test('asking for a change needs a choice, and a message for a change', function () {
    $this->post('/book-now/', booking());
    $booking = BookingRequest::query()->sole();

    $this->post($booking->privatePath(), [])->assertStatus(422)
        ->assertSee('Choose whether to change or cancel this booking.');
    $this->post($booking->privatePath(), ['action' => 'change'])->assertStatus(422)
        ->assertSee('Tell us what you’d like to change.')
        ->assertSee('value="change" checked', escape: false);

    expect($booking->fresh()->customer_request)->toBeNull();
});

test('a closed booking can no longer be changed online', function () {
    $this->post('/book-now/', booking());
    $booking = BookingRequest::query()->sole();
    $booking->update(['status' => 'completed']);

    $this->get($booking->privatePath())->assertSee('This request can’t be changed online any more.')->assertDontSee('name="action"', escape: false);
    $this->post($booking->privatePath(), ['action' => 'cancel'])->assertStatus(409);

    expect($booking->fresh()->customer_request)->toBeNull();
});

test('change requests from other sites are refused', function () {
    $this->post('/book-now/', booking());
    $booking = BookingRequest::query()->sole();

    $this->post($booking->privatePath(), ['action' => 'cancel'], ['Sec-Fetch-Site' => 'cross-site'])->assertForbidden();

    expect($booking->fresh()->customer_request)->toBeNull();
});

test('the seeder adds the booking page to a database that predates it', function () {
    Page::query()->where('slug', 'book-now')->delete();

    $this->seed(ContentSeeder::class);

    expect(Page::query()->where('slug', 'book-now')->value('heading'))->toBe('Book Car Detailing in Winnipeg');
});

test('the form texts come from the database', function () {
    $page = Page::query()->where('slug', 'book-now')->firstOrFail();
    $blocks = $page->blocks;
    $blocks['form']['submit'] = 'Request my appointment';
    $blocks['errors']['name']['required'] = 'Please tell us your name.';
    $page->update(['blocks' => $blocks]);

    $this->get('/book-now/')->assertSee('Request my appointment');
    $this->post('/book-now/', booking(['name' => '']))->assertSee('Please tell us your name.');
});
