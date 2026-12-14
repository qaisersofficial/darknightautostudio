<?php

use App\Models\Setting;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => $this->withoutVite());

test('the home page shows the business details from the database', function () {
    $response = $this->get('/')->assertOk();

    $response->assertSee('Dark Knight Auto Studio')
        ->assertSee('tel:+14316889189', escape: false)
        ->assertSee('info@darkknightautostudio.ca')
        ->assertSee('3 Sandpiper Dr');

    expect(substr_count($response->getContent(), '<h1'))->toBe(1);
});

test('an unknown address is a 404 with a way home', function () {
    $this->get('/no-such-page/')->assertNotFound()->assertSee('Page not found');
});

test('search engines are told to stay away until launch', function (string $path) {
    $this->get($path)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
})->with(['/', '/no-such-page/', '/up']);

test('the noindex signals go away at launch', function () {
    config(['site.indexable' => true]);

    $this->get('/')->assertHeaderMissing('X-Robots-Tag')->assertDontSee('noindex');
});

test('public pages set no cookies', function (string $path) {
    expect($this->get($path)->headers->getCookies())->toBeEmpty();
})->with(['/', '/no-such-page/', '/up']);

test('a cached page never touches the database', function () {
    $first = $this->get('/')->assertOk();

    DB::enableQueryLog();
    $second = $this->get('/')->assertOk();
    $this->get('/?utm_source=advert')->assertOk();

    expect(DB::getQueryLog())->toBeEmpty()
        ->and($second->getContent())->toBe($first->getContent());
});

test('the health check never touches the database', function () {
    DB::enableQueryLog();

    $this->get('/up')->assertOk();

    expect(DB::getQueryLog())->toBeEmpty();
});

test('saving the settings clears the cached page', function () {
    $this->get('/')->assertSee('3 Sandpiper Dr');

    Setting::query()->firstOrFail()->update(['street' => '10 Example Road']);

    $this->get('/')->assertSee('10 Example Road')->assertDontSee('3 Sandpiper Dr');
});

// A cached page is shown to everyone, so nothing one visitor sends may shape it.
test('a forged host header cannot get into the cached page', function () {
    $this->withVite();

    $this->get('/', ['X-Forwarded-Host' => 'attacker.example', 'X-Forwarded-Prefix' => '/evil'])->assertOk();

    $this->get('/')->assertDontSee('attacker.example')->assertDontSee('/evil');
});

test('built files are linked without a host name', function () {
    $this->withVite();

    $this->get('/')->assertSee('href="/build/assets/', escape: false);
});
