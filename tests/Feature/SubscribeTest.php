<?php

use App\Mail\SubscriptionConfirmation;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Support\PageCache;
use App\Support\SubscriberCsv;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    $this->withoutVite();
    Mail::fake();
});

/** @return array<string, string> */
function signup(array $changes = []): array
{
    return array_merge(['email' => 'Sam.Rider@Example.com', 'consent' => '1', 'source' => 'footer', 'website' => ''], $changes);
}

function subscriber(string $email = 'sam.rider@example.com'): Subscriber
{
    return Subscriber::query()->where('email', $email)->firstOrFail();
}

test('the sign-up page has one H1, labelled fields and no form token', function () {
    $html = $this->get('/subscribe/')->assertOk()->assertSee('action="/subscribe/"', escape: false)->getContent();

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->not->toContain('name="_token"')
        ->and($html)->toContain('for="subscribe-email"')->toContain('id="subscribe-email"')
        ->and($html)->toContain('for="subscribe-consent"');
});

test('a sign-up is saved as pending, with the address in lower case, and a confirmation is emailed', function () {
    $this->post('/subscribe/', signup())->assertStatus(303)->assertHeader('Location', '/subscribe/?sent=1');

    $subscriber = subscriber();
    expect($subscriber->status)->toBe('pending')->and($subscriber->source)->toBe('footer')
        ->and($subscriber->consented_at)->not->toBeNull()->and($subscriber->confirmed_at)->toBeNull();

    Mail::assertSent(SubscriptionConfirmation::class, fn (SubscriptionConfirmation $mail) => $mail->hasTo('sam.rider@example.com'));
});

test('the confirmation email links to a page, not to an action, and offers unsubscribing', function () {
    config(['app.url' => 'https://www.example.test']);
    $this->post('/subscribe/', signup());
    $subscriber = subscriber();

    Mail::assertSent(SubscriptionConfirmation::class, function (SubscriptionConfirmation $mail) use ($subscriber) {
        $html = $mail->render();

        return str_contains($html, 'https://www.example.test/subscribe/confirm/'.$subscriber->token.'/')
            && str_contains($html, 'https://www.example.test/unsubscribe/'.$subscriber->token.'/')
            && $mail->headers()->text['List-Unsubscribe'] === '<https://www.example.test/unsubscribe/'.$subscriber->token.'/>'
            && $mail->headers()->text['List-Unsubscribe-Post'] === 'List-Unsubscribe=One-Click';
    });
});

test('the sign-up page afterwards says to check email, and gives the same answer for a known address', function () {
    $first = $this->followingRedirects()->post('/subscribe/', signup())->assertOk()->assertSee('Check Your Email');
    $second = $this->followingRedirects()->post('/subscribe/', signup())->assertOk()->assertSee('Check Your Email');

    expect($second->getContent())->toBe($first->getContent());
    Mail::assertSentCount(1);
});

test('opening the confirm link changes nothing; pressing the button does, once', function () {
    $this->post('/subscribe/', signup());
    $subscriber = subscriber();

    $this->get($subscriber->confirmPath())->assertOk()->assertSee('Yes, subscribe me')->assertSee('sam.rider@example.com');
    $this->get($subscriber->confirmPath())->assertOk();
    expect($subscriber->fresh()->status)->toBe('pending');

    $this->post($subscriber->confirmPath())->assertOk()->assertSee('You Are Subscribed');
    $confirmedAt = $subscriber->fresh()->confirmed_at;
    expect($subscriber->fresh()->status)->toBe('confirmed')->and($confirmedAt)->not->toBeNull();

    $this->get($subscriber->confirmPath())->assertOk()->assertSee('already subscribed')->assertDontSee('Yes, subscribe me');
    $this->post($subscriber->confirmPath())->assertOk();
    expect($subscriber->fresh()->confirmed_at->equalTo($confirmedAt))->toBeTrue();
});

test('opening the unsubscribe link changes nothing; pressing the button does', function () {
    $this->post('/subscribe/', signup());
    $subscriber = subscriber();
    $this->post($subscriber->confirmPath());

    $this->get($subscriber->unsubscribePath())->assertOk()->assertSee('Unsubscribe');
    expect($subscriber->fresh()->status)->toBe('confirmed');

    $this->post($subscriber->unsubscribePath())->assertOk()->assertSee('You Are Unsubscribed');
    expect($subscriber->fresh()->status)->toBe('unsubscribed')->and($subscriber->fresh()->unsubscribed_at)->not->toBeNull();

    $this->get($subscriber->unsubscribePath())->assertOk()->assertSee('You Are Unsubscribed');
});

test('a mail program can unsubscribe in one step with a POST', function () {
    $this->post('/subscribe/', signup());
    $subscriber = subscriber();

    $this->post($subscriber->unsubscribePath(), ['List-Unsubscribe' => 'One-Click'])->assertOk();

    expect($subscriber->fresh()->status)->toBe('unsubscribed');
});

test('an unsubscribed address can sign up again, with a new link and new consent', function () {
    $this->post('/subscribe/', signup());
    $first = subscriber();
    $oldToken = $first->token;
    $this->post($first->confirmPath());
    $this->post($first->unsubscribePath());

    $this->post('/subscribe/', signup())->assertStatus(303);

    $again = subscriber();
    expect($again->status)->toBe('pending')->and($again->unsubscribed_at)->toBeNull()->and($again->token)->not->toBe($oldToken);
    Mail::assertSentCount(2);
    $this->get('/subscribe/confirm/'.$oldToken.'/')->assertNotFound();
});

test('a confirmed address is not emailed again, and a recent pending one is not either', function () {
    $this->post('/subscribe/', signup());
    $this->post('/subscribe/', signup());
    Mail::assertSentCount(1);

    $this->post(subscriber()->confirmPath());
    subscriber()->forceFill(['confirmation_sent_at' => now()->subHour()])->save();
    $this->post('/subscribe/', signup());
    Mail::assertSentCount(1);
});

test('a pending address gets a reminder after ten minutes', function () {
    $this->post('/subscribe/', signup());
    subscriber()->forceFill(['confirmation_sent_at' => now()->subMinutes(11)])->save();

    $this->post('/subscribe/', signup());

    Mail::assertSentCount(2);
});

test('an unknown or broken link is "not found"', function (string $path) {
    $this->get($path)->assertNotFound();
    $this->post($path)->assertNotFound();
})->with(['/subscribe/confirm/'.'a'.'/', '/unsubscribe/'.'zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz'.'/', '/unsubscribe/short/']);

test('the sign-up page behind a link is private and never cached', function () {
    config(['site.cache_pages' => true, 'site.indexable' => true]);
    $this->post('/subscribe/', signup());
    $subscriber = subscriber();

    $this->get($subscriber->confirmPath())->assertSee('noindex', escape: false);
    expect(PageCache::store()->get('page:'.$subscriber->confirmPath()))->toBeNull();
});

test('a bad sign-up shows errors beside the field and in a summary, and keeps what was typed', function () {
    $response = $this->post('/subscribe/', signup(['email' => 'nope', 'consent' => '']))->assertStatus(422);

    $response->assertSee('There is a problem with your sign-up')
        ->assertSee('Enter an email address like name@example.com.')
        ->assertSee('Tick the box to agree to receive emails.')
        ->assertSee('data-error-summary', escape: false)
        ->assertSee('value="nope"', escape: false)
        ->assertSee('aria-invalid="true"', escape: false);
    expect(Subscriber::query()->count())->toBe(0);
});

test('the trap field and a cross-site post are refused', function () {
    $this->post('/subscribe/', signup(['website' => 'http://spam']))->assertStatus(422)->assertSee('could not sign you up');
    $this->post('/subscribe/', signup(), ['Sec-Fetch-Site' => 'cross-site'])->assertForbidden();
    expect(Subscriber::query()->count())->toBe(0);
});

test('a visitor gets five tries in ten minutes', function () {
    foreach (range(1, 5) as $i) {
        $this->post('/subscribe/', signup(['email' => "p{$i}@example.com"]));
    }
    $this->post('/subscribe/', signup(['email' => 'p6@example.com']))->assertStatus(429)->assertSee('Too many sign-ups');
    expect(Subscriber::query()->count())->toBe(5);
});

test('the daily cap for everyone is enforced', function () {
    foreach (range(1, 40) as $i) {
        RateLimiter::hit('subscribe:everyone-day', 86400);
    }

    $this->post('/subscribe/', signup())->assertStatus(429);
    expect(Subscriber::query()->count())->toBe(0);
});

test('a sign-up is kept even when the email cannot be sent', function () {
    Mail::shouldReceive('to')->andThrow(new RuntimeException('refused'));

    $this->post('/subscribe/', signup())->assertStatus(303);

    expect(subscriber()->email_error)->toContain('refused')->and(subscriber()->confirmation_sent_at)->toBeNull();
});

test('nothing is sent when the email service is not set up in production', function () {
    app()->detectEnvironment(fn (): string => 'production');
    config(['mail.default' => 'log']);

    $this->post('/subscribe/', signup())->assertStatus(303);

    Mail::assertNothingSent();
    expect(subscriber()->email_error)->toContain('Not sent');
});

test('the footer and the offer box share one sign-up, with their own unique field ids', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('id="footer-email"')->toContain('id="offer-email"')
        ->and($html)->toContain('action="/subscribe/"')
        ->and($html)->toContain('data-offer');

    preg_match_all('~\bid="([^"]+)"~', $html, $ids);
    expect(array_diff_assoc($ids[1], array_unique($ids[1])))->toBe([]);
});

test('the offer box is on the home page and the blog only, and can be switched off', function () {
    $this->get('/')->assertSee('data-offer', escape: false);
    $this->get('/diy-blog/')->assertSee('data-offer', escape: false);
    $this->get('/protect-car-paint-winnipeg-winter/')->assertSee('data-offer', escape: false);
    $this->get('/book-now/')->assertDontSee('data-offer', escape: false);
    $this->get('/window-tinting/')->assertDontSee('data-offer', escape: false);

    Setting::query()->update(['offer_panel_enabled' => false]);
    PageCache::clear();

    $this->get('/')->assertDontSee('data-offer', escape: false);
});

test('subscribers export with formulas made harmless and only what was asked', function () {
    $this->post('/subscribe/', signup(['email' => '=cmd@example.com']));
    $this->post('/subscribe/', signup(['email' => 'ok@example.com']));

    $csv = SubscriberCsv::write(Subscriber::query()->orderBy('id')->get());

    expect($csv)->toContain("'=cmd@example.com")->toContain('ok@example.com')->not->toContain('token');
});
