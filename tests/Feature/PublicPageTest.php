<?php

use App\Models\Page;
use App\Models\Review;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => $this->withoutVite());

const CONTENT_PAGES = ['/', '/about/', '/contact/', '/privacy-policy/', '/accessibility/', '/book-now/', ...SERVICE_PAGES, '/diy-blog/', '/category/winter/', '/category/detailing/', '/subscribe/', '/search/', ...BLOG_POSTS];

test('each page has one H1 and its own title and description', function (string $path) {
    $html = $this->get($path)->assertOk()->getContent();

    preg_match('~<title>(.*?)</title>~s', $html, $title);
    preg_match('~<meta name="description" content="([^"]+)">~', $html, $description);

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($title[1] ?? '')->toContain('Dark Knight Auto Studio')
        ->and($description[1] ?? '')->not->toBe('');
})->with(CONTENT_PAGES);

test('no two pages share a title or a description', function () {
    $titles = $descriptions = [];

    foreach (CONTENT_PAGES as $path) {
        $html = $this->get($path)->getContent();
        preg_match('~<title>(.*?)</title>~s', $html, $title);
        preg_match('~<meta name="description" content="([^"]+)">~', $html, $description);
        $titles[] = $title[1];
        $descriptions[] = $description[1];
    }

    expect(array_unique($titles))->toHaveCount(count(CONTENT_PAGES))
        ->and(array_unique($descriptions))->toHaveCount(count(CONTENT_PAGES));
});

test('the home page shows its text, reviews and services from the database', function () {
    $this->get('/')->assertOk()
        ->assertSee('Car Detailing in Winnipeg')
        ->assertSee('Bring Back the Brilliance')
        ->assertSee('Farooq Haider')
        ->assertSee('<a class="inline-flex min-h-11 items-center text-ink underline decoration-rust decoration-2 underline-offset-4 hover:text-rust" href="/headlight-polish/">Headlight Polish</a>', escape: false)
        ->assertSee('href="https://www.instagram.com/dark_knight_detail/"', escape: false);
});

test('unconfirmed claims are not repeated', function (string $path) {
    $this->get($path)->assertDontSee('24/7')->assertDontSee('100+')->assertDontSee('5.0')->assertDontSee('darkknightautostudio.ca/', escape: false);
})->with(CONTENT_PAGES);

test('every page shows the business details and the menu', function (string $path) {
    $response = $this->get($path);

    $response->assertSee('Dark Knight Auto Studio')
        ->assertSee('tel:+14316889189', escape: false)
        ->assertSee('https://wa.me/14316889189?text=Hello%20Dark%20Knight%20Auto%20Studio', escape: false)
        ->assertSee('info@darkknightautostudio.ca')
        ->assertSee('3 Sandpiper Dr')
        ->assertSee('href="/window-tinting/"', escape: false)
        ->assertSee('href="/seat-shampooing/"', escape: false)
        ->assertSee('href="/privacy-policy/"', escape: false);
})->with([...CONTENT_PAGES, '/no-such-page/']);

test('the current page is marked in the menu', function () {
    $html = $this->get('/about/')->getContent();

    expect($html)->toMatch('~href="/about/"\s+aria-current="page"~')
        ->and($html)->not->toMatch('~href="/contact/"\s+aria-current="page"~');
});

test('an address without the ending slash redirects to the one with it', function () {
    $this->get('/about')->assertStatus(301)->assertRedirect('/about/');
    $this->get('/contact?utm_source=advert')->assertStatus(301)->assertRedirect('/contact/?utm_source=advert');
});

test('the redirect keeps to this site whatever host is sent', function () {
    $location = $this->get('/about', ['X-Forwarded-Host' => 'attacker.example'])->headers->get('Location');

    expect($location)->not->toContain('attacker.example');
});

test('page text is Markdown, with raw HTML removed', function () {
    Page::query()->where('slug', 'about')->firstOrFail()->update([
        'body' => "## Heading\n\n<script>alert(1)</script>\n\n[bad](javascript:alert(1))",
    ]);

    $this->get('/about/')->assertSee('<h2>Heading</h2>', escape: false)
        ->assertDontSee('<script>alert', escape: false)
        ->assertDontSee('javascript:alert', escape: false);
});

test('hidden reviews stay off the home page', function () {
    Review::query()->where('author', 'Farooq Haider')->update(['is_published' => false]);

    $this->get('/')->assertDontSee('Farooq Haider')->assertSee('Donardo Umali');
});

test('an unknown address is a 404 with a way home', function () {
    $this->get('/no-such-page/')->assertNotFound()->assertSee('Page not found');
});

test('search engines are told to stay away until launch', function (string $path) {
    $this->get($path)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
})->with(['/', '/about/', '/no-such-page/', '/up']);

test('the noindex signals go away at launch', function () {
    config(['site.indexable' => true]);

    $this->get('/')->assertHeaderMissing('X-Robots-Tag')->assertDontSee('noindex');
});

test('public pages set no cookies', function (string $path) {
    expect($this->get($path)->headers->getCookies())->toBeEmpty();
})->with([...CONTENT_PAGES, '/about', '/no-such-page/', '/up']);

test('a cached page never touches the database', function (string $path) {
    $first = $this->get($path)->assertOk();

    DB::enableQueryLog();
    $second = $this->get($path)->assertOk();
    $this->get($path.'?utm_source=advert')->assertOk();

    expect(DB::getQueryLog())->toBeEmpty()
        ->and($second->getContent())->toBe($first->getContent());
})->with(CONTENT_PAGES);

test('the "not found" page never touches the database once the menu is cached', function () {
    // The first unknown address looks up the list of posts; after that it is cached.
    $this->get('/');
    $this->get('/no-such-page/')->assertNotFound();

    DB::enableQueryLog();
    $this->get('/no-such-page/')->assertNotFound();

    expect(DB::getQueryLog())->toBeEmpty();
});

test('the health check never touches the database', function () {
    DB::enableQueryLog();

    $this->get('/up')->assertOk();

    expect(DB::getQueryLog())->toBeEmpty();
});

test('saving content clears the cached pages', function () {
    $this->get('/')->assertSee('3 Sandpiper Dr');
    $this->get('/about/')->assertSee('Our Background');

    Setting::query()->firstOrFail()->update(['street' => '10 Example Road']);
    Page::query()->where('slug', 'about')->firstOrFail()->update(['body' => '## Our Story']);
    Service::query()->where('slug', 'window-tinting')->firstOrFail()->update(['name' => 'Window Film']);

    $this->get('/')->assertSee('10 Example Road')->assertDontSee('3 Sandpiper Dr')->assertSee('Window Film');
    $this->get('/about/')->assertSee('Our Story')->assertDontSee('Our Background');
});

// A cached page is shown to everyone, so nothing one visitor sends may shape it.
test('a forged host header cannot get into the cached page', function () {
    $this->withVite();

    $this->get('/', ['X-Forwarded-Host' => 'attacker.example', 'X-Forwarded-Prefix' => '/evil'])->assertOk();

    $this->get('/')->assertDontSee('attacker.example')->assertDontSee('/evil');
});

test('built files are linked without a host name', function () {
    $this->withVite();

    $this->get('/')->assertSee('href="/build/assets/', escape: false)->assertSee('src="/build/assets/', escape: false);
});
