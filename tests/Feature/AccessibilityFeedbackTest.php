<?php

use App\Mail\AccessibilityAlert;
use App\Models\AccessibilityFeedback;
use App\Models\Page;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->withoutVite();
    Mail::fake();
});

/** @return array<string, string> */
function feedback(array $changes = []): array
{
    return array_merge(['name' => 'Pat', 'contact' => 'pat@example.com', 'message' => 'The menu is hard to use with my screen reader.', 'consent' => '1', 'website' => ''], $changes);
}

test('the accessibility page has its statement and a labelled feedback form, without a form token', function () {
    $html = $this->get('/accessibility/')->assertOk()->assertSee('How We Test')->assertSee('Tell Us About a Problem or Ask for Another Format')->getContent();

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->not->toContain('name="_token"')
        ->and($html)->toContain('for="feedback-message"')->toContain('id="feedback-message"')->toContain('for="feedback-consent"');
});

test('a message is saved and the studio is told', function () {
    $this->post('/accessibility/', feedback())->assertStatus(303)->assertHeader('Location', '/accessibility/?sent=1#feedback');

    $saved = AccessibilityFeedback::query()->firstOrFail();
    expect($saved->message)->toContain('screen reader')->and($saved->is_handled)->toBeFalse()->and($saved->studio_emailed_at)->not->toBeNull();
    Mail::assertSent(AccessibilityAlert::class, fn (AccessibilityAlert $mail) => $mail->hasTo('qaisers.official@gmail.com') && str_contains($mail->render(), 'screen reader'));

    $this->get('/accessibility/?sent=1')->assertSee('Thank You, We Have Your Message');
});

test('name and contact details are optional', function () {
    $this->post('/accessibility/', feedback(['name' => '', 'contact' => '']))->assertStatus(303);

    expect(AccessibilityFeedback::query()->firstOrFail()->only(['name', 'contact']))->toBe(['name' => null, 'contact' => null]);
});

test('the message is kept even if the email to the studio fails', function () {
    Mail::shouldReceive('to')->andThrow(new RuntimeException('refused'));

    $this->post('/accessibility/', feedback())->assertStatus(303);

    expect(AccessibilityFeedback::query()->firstOrFail()->email_error)->toContain('refused');
});

test('errors are beside the fields and in a summary, and the form keeps what was typed', function () {
    $this->post('/accessibility/', feedback(['message' => '', 'consent' => '', 'name' => 'Pat']))->assertStatus(422)
        ->assertSee('There is a problem with your message')
        ->assertSee('Write your message.')
        ->assertSee('Tick the box to agree, so we can keep your message.')
        ->assertSee('data-error-summary', escape: false)
        ->assertSee('value="Pat"', escape: false)
        ->assertSee('How We Test');
    expect(AccessibilityFeedback::query()->count())->toBe(0);
});

test('a long message, the trap field, a cross-site post and too many tries are refused', function () {
    $this->post('/accessibility/', feedback(['message' => str_repeat('a', 2001)]))->assertStatus(422)->assertSee('Shorten your message');
    $this->post('/accessibility/', feedback(['website' => 'x']))->assertStatus(422);
    $this->post('/accessibility/', feedback(), ['Sec-Fetch-Site' => 'cross-site'])->assertForbidden();
    expect(AccessibilityFeedback::query()->count())->toBe(0);
});

test('a visitor gets five messages in ten minutes', function () {
    foreach (range(1, 5) as $i) {
        $this->post('/accessibility/', feedback())->assertStatus(303);
    }

    $this->post('/accessibility/', feedback())->assertStatus(429)->assertSee('Too many messages');
    expect(AccessibilityFeedback::query()->count())->toBe(5);
});

test('marking a message dealt with records the date', function () {
    $this->post('/accessibility/', feedback());
    $saved = AccessibilityFeedback::query()->firstOrFail();

    $saved->update(['is_handled' => true, 'action_taken' => 'Replied by email.']);
    expect($saved->fresh()->handled_at)->not->toBeNull();

    $saved->update(['is_handled' => false]);
    expect($saved->fresh()->handled_at)->toBeNull();
});

test('the privacy policy and accessibility statement say what is kept and how motion is handled', function () {
    $this->get('/privacy-policy/')->assertSee('Offers and News')->assertSee('Your email address, if you sign up')->assertSee('offer box');
    $this->get('/accessibility/')->assertSee('sections sliding into view')->assertSee('The map on the contact page is made by Google');
});

test('the migration brings the privacy and accessibility texts of a live database up to date, and only once', function () {
    $privacy = Page::query()->where('slug', 'privacy-policy')->firstOrFail();
    $privacy->update([
        'body' => str_replace(["## Offers and News\n\nWe email offers and news only to people who sign up and confirm by pressing the button in our first email. Every email has a link to unsubscribe. We keep your address, when you agreed and when you confirmed or unsubscribed, so we can show that you agreed. We do not share the list.\n\n", ' Your browser may remember on this device that you have seen our offer box, so that it does not appear again.'], '', $privacy->body),
        'lead' => str_replace('December 25', 'December 20', $privacy->lead),
    ]);
    expect($privacy->fresh()->body)->not->toContain('Offers and News');

    $migration = require database_path('migrations/2026_12_21_000002_update_privacy_and_accessibility_texts.php');
    $migration->up();
    $once = $privacy->fresh()->body;
    $migration->up();

    expect($once)->toContain('## Offers and News')->toContain('offer box')
        ->and($privacy->fresh()->body)->toBe($once)
        ->and($privacy->fresh()->lead)->toContain('December 21, 2026');
});
