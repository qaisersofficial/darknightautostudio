<?php

use App\Models\Service;
use Database\Seeders\ContentSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => $this->withoutVite());

test('all 12 services have a page at their WordPress address', function () {
    $links = Service::query()->get()->map->url()->sort()->values()->all();

    expect($links)->toBe(collect(SERVICE_PAGES)->sort()->values()->all());
});

test('the one H1 names the service and the city', function (string $path) {
    $html = $this->get($path)->assertOk()->getContent();

    preg_match_all('~<h1[^>]*>(.*?)</h1>~s', $html, $headings);

    expect($headings[1])->toHaveCount(1)
        ->and($headings[1][0])->toEndWith('in Winnipeg');
})->with(SERVICE_PAGES);

test('the title names the service and the business', function () {
    $this->get('/headlight-polish/')->assertSee('<title>Headlight Restoration in Winnipeg | Dark Knight Auto Studio</title>', escape: false);
});

test('every page has an "At a glance" box with time, price and what is included', function (string $path) {
    $this->get($path)->assertSee('At a glance')->assertSee('Time needed')->assertSee('Price')->assertSee('What’s included');
})->with(SERVICE_PAGES);

test('the box shows the time the studio has given, or asks', function () {
    $this->get('/headlight-polish/')->assertSee('1 to 2 hours');
    $this->get('/steam-cleaning/')->assertSee('Ask us for an estimate');
});

test('without a confirmed price the box offers a free quote', function () {
    $this->get('/window-tinting/')->assertSee('Free quote');

    Service::query()->where('slug', 'window-tinting')->firstOrFail()->update(['price' => 'From $199']);

    $this->get('/window-tinting/')->assertSee('From $199')->assertDontSee('Free quote');
});

test('main services list their sub-services', function () {
    $this->get('/exterior-detailing/')
        ->assertSee('Exterior Services')
        ->assertSee('href="/clay-bar-treatment/"', escape: false)
        ->assertSee('href="/exhaust-tip-polishing/"', escape: false);
});

test('the exterior texts sit under the right headings', function () {
    $html = $this->get('/exterior-detailing/')->getContent();

    expect($html)->toMatch('~Hand Wash</h3>\s*<p[^>]*>A careful hand wash~')
        ->and($html)->toMatch('~Paint Decontamination</h3>\s*<p[^>]*>Paint-safe clay treatment~');
});

test('sub-services lead back to their main service', function () {
    $this->get('/seat-shampooing/')
        ->assertSee('<nav aria-label="Breadcrumb">', escape: false)
        ->assertSee('href="/interior-detailing/"', escape: false)
        ->assertSee('Related Services');
});

test('every page shows its questions and answers', function (string $path) {
    $html = $this->get($path)->getContent();

    expect(substr_count($html, '<h3 class="text-xl">'))->toBeGreaterThanOrEqual(3);
})->with(SERVICE_PAGES);

test('each page books its own service, online or on WhatsApp', function () {
    $this->get('/window-tinting/')
        ->assertSee('href="/book-now/?service=window-tinting"', escape: false)
        ->assertSee('https://wa.me/14316889189?text=Hi%2C%20I%20want%20to%20get%20a%20quote%20for%20Window%20Tinting.', escape: false)
        ->assertSee('https://wa.me/14316889189?text=Hi%2C%20I%20want%20to%20book%20Window%20Tinting.', escape: false);
});

test('claims the studio has not confirmed are left out', function (string $path) {
    $this->get($path)->assertDontSee('99%')->assertDontSee('99.9')->assertDontSee('100+')->assertDontSee('Top rated')->assertDontSee('24/7')->assertDontSee('ceramic coating');
})->with(SERVICE_PAGES);

test('headings carry no emoji', function (string $path) {
    preg_match_all('~<h[1-3][^>]*>(.*?)</h[1-3]>~s', $this->get($path)->getContent(), $headings);

    expect(implode('', $headings[1]))->not->toMatch('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u');
})->with(SERVICE_PAGES);

test('photos are shown with their descriptions once the studio adds them', function () {
    // The photo beside the heading is the page's only picture until a gallery is added.
    // The header and footer logos, and the one photo.
    expect(substr_count($this->get('/headlight-polish/')->getContent(), '<img'))->toBe(3);

    Service::query()->where('slug', 'headlight-polish')->firstOrFail()->update(['gallery' => [
        ['src' => '/images/headlight-after.webp', 'alt' => 'A clear headlight after polishing', 'width' => 800, 'height' => 600],
    ]]);

    $this->get('/headlight-polish/')
        ->assertSee('Clearer Vision')
        ->assertSee('src="/images/headlight-after.webp" alt="A clear headlight after polishing"', escape: false);
});

test('an unknown address is a 404 that never touches the database', function () {
    // The first unknown address looks up the list of posts; after that it is cached.
    $this->get('/');
    $this->get('/no-such-service/')->assertNotFound();

    DB::enableQueryLog();
    $this->get('/no-such-service/')->assertNotFound();

    expect(DB::getQueryLog())->toBeEmpty();
});

test('a new service gets a page as soon as it is saved', function () {
    $this->get('/');

    Service::create(['slug' => 'ceramic-coating', 'name' => 'Ceramic Coating', 'heading' => 'Ceramic Coating in Winnipeg']);

    $this->get('/ceramic-coating/')->assertOk()->assertSee('Ceramic Coating in Winnipeg');
});

test('services made before their pages had text get it, and edits are kept', function () {
    Service::query()->where('slug', 'engine-detailing')->update(['heading' => null, 'faqs' => null, 'summary' => null]);
    Service::query()->where('slug', 'window-tinting')->update(['heading' => 'Tint by Us in Winnipeg']);

    $this->seed(ContentSeeder::class);

    $engine = Service::query()->where('slug', 'engine-detailing')->firstOrFail();

    expect($engine->heading)->toBe('Engine Bay Detailing in Winnipeg')
        ->and($engine->faqs)->toHaveCount(3)
        ->and($engine->summary)->toBe('Safely degrease and dress your engine bay.')
        ->and(Service::query()->where('slug', 'window-tinting')->value('heading'))->toBe('Tint by Us in Winnipeg');
});
