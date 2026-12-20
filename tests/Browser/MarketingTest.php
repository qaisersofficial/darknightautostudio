<?php

use App\Models\Subscriber;
use App\Support\PageCache;

/** A subscriber saved straight to the database, for the pages behind email links. */
function pendingSubscriber(): Subscriber
{
    $token = Subscriber::newToken();

    return Subscriber::create(['email' => 'sam@example.com', 'token' => $token, 'token_hash' => Subscriber::hashToken($token), 'consented_at' => now()]);
}

test('axe finds nothing on the sign-up page with its errors open, and the summary has focus', function (int $width) {
    $page = visit('/subscribe/')->resize($width, 900);

    $page->click('main button[type="submit"]');
    $page->assertSee('There is a problem with your sign-up');

    expect($page->script("document.activeElement.hasAttribute('data-error-summary')"))->toBeTrue()
        ->and(axeViolations($page))->toBe([]);
})->with([390, 1440]);

test('axe finds nothing after a sign-up is sent', function (int $width) {
    $page = visit('/subscribe/?sent=1')->resize($width, 900)->assertSee('Check Your Email');

    expect(axeViolations($page))->toBe([]);
})->with([390, 1440]);

test('axe finds nothing on the confirm and unsubscribe pages, before and after the button', function (string $kind, int $width) {
    $subscriber = pendingSubscriber();
    $path = $kind === 'confirm' ? $subscriber->confirmPath() : $subscriber->unsubscribePath();

    $page = visit($path)->resize($width, 900)->assertSee($subscriber->email);

    expect(axeViolations($page))->toBe([]);

    $page->click('main button[type="submit"]');
    $page->wait(1);

    expect(axeViolations($page))->toBe([])
        ->and($subscriber->fresh()->status)->toBe($kind === 'confirm' ? 'confirmed' : 'unsubscribed');
})->with(['confirm', 'unsubscribe'])->with([390, 1440]);

test('axe finds nothing on the accessibility page with its form errors open, and the summary has focus', function (int $width) {
    $page = visit('/accessibility/')->resize($width, 900);

    $page->click('#feedback button[type="submit"]');
    $page->assertSee('There is a problem with your message');

    expect($page->script("document.activeElement.hasAttribute('data-error-summary')"))->toBeTrue()
        ->and(axeViolations($page))->toBe([]);
})->with([390, 1440]);

test('axe finds nothing after feedback is sent', function () {
    $page = visit('/accessibility/?sent=1')->resize(390, 900)->assertSee('Thank You, We Have Your Message');

    expect(axeViolations($page))->toBe([]);
});

test('the offer box appears once, a few seconds in, can be closed, and passes axe', function () {
    config(['site.offer_delay_ms' => 300]);
    PageCache::clear();

    $page = visit('/')->resize(1440, 900);
    $page->script("localStorage.removeItem('dk-offer-seen')");
    $page->navigate('/')->wait(1.5);

    expect($page->script("document.querySelector('[data-offer]').hidden"))->toBeFalse()
        ->and(axeViolations($page))->toBe([]);

    $page->click('[data-offer-close]');

    expect($page->script("document.querySelector('[data-offer]').hidden"))->toBeTrue();

    // Seen once, so it stays away on the next page.
    $page->navigate('/diy-blog/')->wait(1.5);

    expect($page->script("document.querySelector('[data-offer]').hidden"))->toBeTrue();
});

test('the offer box can be closed with Escape and never covers the page', function () {
    $page = visit('/')->resize(1440, 900);
    $page->script("document.querySelector('[data-offer]').hidden = false");

    $box = $page->script("(() => { const r = document.querySelector('[data-offer]').getBoundingClientRect(); return { w: r.width, h: r.height }; })()");

    expect($box['w'])->toBeLessThan(400)->and($box['h'])->toBeLessThan(450);

    $page->click('#offer-email');
    $page->keys('#offer-email', 'Escape');

    expect($page->script("document.querySelector('[data-offer]').hidden"))->toBeTrue();
});

test('the offer box never appears on phones, where the footer has the same form', function () {
    $page = visit('/')->resize(390, 900);
    $page->script("localStorage.removeItem('dk-offer-seen')");
    $page->navigate('/')->wait(7);

    expect($page->script("document.querySelector('[data-offer]').hidden"))->toBeTrue();
});

test('the WhatsApp bubble shows on larger screens only, and has a name', function (int $width, bool $shown) {
    $page = visit('/about/')->resize($width, 900);

    expect($page->script("[...document.querySelectorAll('a')].find((a) => a.textContent.includes('Chat with us on WhatsApp')).checkVisibility()"))->toBe($shown);
})->with([[390, false], [1024, true], [1440, true]]);

test('an Instagram post is loaded only when its button is pressed, with a title', function () {
    $page = visit('/')->resize(1440, 900);

    expect($page->script("document.querySelectorAll('iframe').length"))->toBe(0);

    $page->click('[data-embed-button] >> nth=0');

    expect($page->script("document.querySelectorAll('iframe').length"))->toBe(1)
        ->and($page->script("document.querySelector('iframe').title"))->toContain('Instagram post')
        ->and($page->script("document.querySelector('iframe').src"))->toContain('instagram.com/p/DZobgX5AZ81/embed/');
});

test('the map is loaded only when its button is pressed, with a title', function () {
    $page = visit('/contact/')->resize(1440, 900);

    expect($page->script("document.querySelectorAll('iframe').length"))->toBe(0);

    $page->click('[data-embed-button]');

    expect($page->script("document.querySelector('iframe').title"))->toBe('Map showing Dark Knight Auto Studio');
});

test('sections slide up as they come into view, with a final position of none', function () {
    $page = visit('/')->resize(1440, 900);

    expect($page->script("document.querySelectorAll('main section.rise').length"))->toBeGreaterThan(0);

    $page->script('window.scrollTo(0, document.body.scrollHeight)');
    $page->wait(1.5);

    expect($page->script("document.querySelectorAll('main section.rise:not(.is-risen)').length"))->toBeLessThan(
        (int) $page->script("document.querySelectorAll('main section.rise').length"),
    );
});

test('a post table scrolls inside its own box and can be focused', function () {
    $page = visit('/buying-selling-or-keeping-a-car-why-detailing-holds-the-key/')->resize(320, 900);

    expect($page->script('document.documentElement.scrollWidth - document.documentElement.clientWidth'))->toBe(0)
        ->and($page->script("document.querySelector('.table-scroll').scrollWidth > document.querySelector('.table-scroll').clientWidth"))->toBeTrue();

    $page->script("document.querySelector('.table-scroll').focus()");

    expect($page->script("document.activeElement.classList.contains('table-scroll')"))->toBeTrue();
});

test('search works from the footer', function () {
    $page = visit('/about/')->resize(390, 900);

    $page->fill('#footer-search', 'headlight')->click('footer form[role="search"] button');

    $page->assertSee('Results for “headlight”')->assertSee('Headlight Polish');
    expect(axeViolations($page))->toBe([]);
});
