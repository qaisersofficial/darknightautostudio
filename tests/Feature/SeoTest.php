<?php

use App\Http\Middleware\SecurityHeaders;
use App\Models\Post;
use App\Models\Setting;
use App\Support\PageCache;
use App\Support\Seo;

beforeEach(fn () => $this->withoutVite());

/** Pages that search engines may index (the search results page says "noindex"). */
const INDEXABLE_PAGES = ['/', '/about/', '/contact/', '/privacy-policy/', '/accessibility/', '/book-now/', ...SERVICE_PAGES, '/diy-blog/', '/category/winter/', '/category/detailing/', '/subscribe/', ...BLOG_POSTS];

/** @return list<array<string, mixed>> the linked data blocks of a page, decoded */
function linkedData(string $html): array
{
    preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $html, $blocks);

    return array_map(fn (string $json): array => json_decode($json, true, 512, JSON_THROW_ON_ERROR), $blocks[1]);
}

test('each indexable page has one canonical address, without a query', function (string $path) {
    $html = $this->get($path.'?utm_source=x')->assertOk()->getContent();

    preg_match_all('~<link rel="canonical" href="([^"]+)">~', $html, $matches);

    expect($matches[1])->toBe([rtrim(config('app.url'), '/').$path]);
})->with(INDEXABLE_PAGES);

test('the booking form with a chosen service has the plain form as its canonical address', function () {
    $this->get('/book-now/?service=paint-correction')->assertOk()
        ->assertSee('<link rel="canonical" href="'.rtrim(config('app.url'), '/').'/book-now/">', escape: false);
});

test('private, search and missing pages have no canonical address', function (string $path) {
    $this->get($path)->assertDontSee('rel="canonical"', escape: false);
})->with(['/search/', '/no-such-page/']);

test('each indexable page has share tags with an absolute image', function (string $path) {
    $html = $this->get($path)->getContent();

    expect($html)->toContain('<meta property="og:title"')
        ->toContain('<meta property="og:description"')
        ->toContain('<meta property="og:url"')
        ->toContain('<meta name="twitter:card" content="summary_large_image">')
        ->toMatch('~<meta property="og:image" content="https?://[^"]+">~')
        ->toMatch('~<meta name="twitter:image" content="https?://[^"]+">~');
})->with(INDEXABLE_PAGES);

test('the default share image is there and 1200 by 630', function () {
    [$width, $height, $type] = getimagesize(public_path('images/share.png'));

    expect([$width, $height, $type])->toBe([Seo::SHARE_IMAGE_WIDTH, Seo::SHARE_IMAGE_HEIGHT, IMAGETYPE_PNG])
        ->and(filesize(public_path('images/share.png')))->toBeLessThan(200_000);
});

test('a post with its own photo shares that photo', function () {
    $post = Post::query()->whereNotNull('image_url')->firstOrFail();

    $this->get($post->url())->assertSee('<meta property="og:image" content="'.e($post->image_url).'">', escape: false)
        ->assertSee('<meta property="og:type" content="article">', escape: false);
});

test('all linked data is valid JSON with the schema.org context', function (string $path) {
    $blocks = linkedData($this->get($path)->getContent());

    expect($blocks)->not->toBeEmpty();

    foreach ($blocks as $block) {
        expect($block['@context'])->toBe('https://schema.org')->and($block['@type'])->not->toBeEmpty();
    }
})->with(array_values(array_diff(INDEXABLE_PAGES, ['/subscribe/', '/category/winter/', '/category/detailing/'])));

test('the home page describes the business from the database, with no invented hours or ratings', function () {
    $html = $this->get('/')->getContent();
    $business = linkedData($html)[0];

    expect($business['@type'])->toBe('AutoWash')
        ->and($business['name'])->toBe('Dark Knight Auto Studio')
        ->and($business['telephone'])->toBe('+14316889189')
        ->and($business['address'])->toMatchArray([
            'streetAddress' => '3 Sandpiper Dr', 'addressLocality' => 'Winnipeg', 'addressRegion' => 'MB', 'postalCode' => 'R3T 5E6', 'addressCountry' => 'CA',
        ])
        ->and($business['geo'])->toBe(['@type' => 'GeoCoordinates', 'latitude' => 49.775887, 'longitude' => -97.1669803])
        ->and($business['hasOfferCatalog']['itemListElement'])->toHaveCount(12)
        ->and($business)->not->toHaveKeys(['openingHours', 'openingHoursSpecification', 'aggregateRating', 'review', 'priceRange']);
});

test('no page marks up star ratings or reviews', function (string $path) {
    expect($this->get($path)->getContent())->not->toContain('aggregateRating')->not->toContain('"Review"')->not->toContain('ratingValue');
})->with(INDEXABLE_PAGES);

test('the business data follows the business details in the admin', function () {
    Setting::query()->update(['street' => '9 Example St', 'hours' => 'Mon to Fri, 9 to 5']);

    $business = linkedData($this->get('/')->getContent())[0];

    expect($business['address']['streetAddress'])->toBe('9 Example St');
});

test('a service page has a service and a breadcrumb trail that matches the menu', function () {
    $blocks = linkedData($this->get('/seat-shampooing/')->getContent());
    $crumbs = collect($blocks[1]['itemListElement'])->pluck('name')->all();

    expect($blocks[0]['@type'])->toBe('Service')
        ->and($blocks[0]['areaServed']['name'])->toBe('Winnipeg')
        ->and($blocks[1]['@type'])->toBe('BreadcrumbList')
        ->and($crumbs)->toBe(['Home', 'Interior Detailing', 'Seat Shampooing'])
        ->and($blocks[1]['itemListElement'][2]['item'])->toBe(rtrim(config('app.url'), '/').'/seat-shampooing/');
});

test('a post has article data with its dates, and a breadcrumb trail', function () {
    $blocks = linkedData($this->get('/protect-car-paint-winnipeg-winter/')->getContent());

    expect($blocks[0]['@type'])->toBe('BlogPosting')
        ->and($blocks[0]['headline'])->not->toBeEmpty()
        ->and($blocks[0]['datePublished'])->toMatch('/^\d{4}-\d{2}-\d{2}T/')
        ->and($blocks[0]['dateModified'])->toMatch('/^\d{4}-\d{2}-\d{2}T/')
        ->and($blocks[0]['publisher']['name'])->toBe('Dark Knight Auto Studio')
        ->and($blocks[1]['itemListElement'])->toHaveCount(3);
});

test('text in the data cannot end the script block', function () {
    expect(Seo::json(['name' => '</script><b>&']))->not->toContain('</script>')->not->toContain('<b>');
});

test('every service page names the city in its title and its one H1', function (string $path) {
    $html = $this->get($path)->getContent();

    preg_match('~<title>(.*?)</title>~s', $html, $title);
    preg_match('~<h1[^>]*>(.*?)</h1>~s', $html, $h1);

    expect($title[1])->toContain('Winnipeg')->and($h1[1])->toContain('Winnipeg');
})->with(SERVICE_PAGES);

test('service pages link to posts, and posts link to services and booking', function () {
    $this->get('/paint-correction/')->assertSee('From our DIY blog')->assertSee('href="/diy-blog/"', escape: false);

    $this->get('/protect-car-paint-winnipeg-winter/')->assertSee('Our detailing services')
        ->assertSee('href="/paint-correction/"', escape: false)
        ->assertSee('href="/book-now/"', escape: false);
});

test('the sitemap lists every indexable page once, and nothing private', function () {
    $response = $this->get('/sitemap.xml')->assertOk();
    $xml = simplexml_load_string($response->getContent());
    $locations = array_map(fn ($url): string => (string) $url->loc, iterator_to_array($xml->url, false));

    expect($response->headers->get('Content-Type'))->toContain('application/xml')
        ->and($response->headers->all())->not->toHaveKey('set-cookie')
        ->and($locations)->toHaveCount(count(INDEXABLE_PAGES))
        ->and(array_unique($locations))->toHaveCount(count($locations));

    foreach (INDEXABLE_PAGES as $path) {
        expect($locations)->toContain(rtrim(config('app.url'), '/').$path);
    }

    expect(implode("\n", $locations))->not->toContain('/search/')->not->toContain('/admin')->not->toContain('/request/');

    foreach ($xml->url as $url) {
        expect((string) $url->lastmod)->toMatch('/^\d{4}-\d{2}-\d{2}$/');
    }
});

test('the sitemap leaves out an unpublished post and follows edits', function () {
    $post = Post::query()->where('slug', 'protect-car-paint-winnipeg-winter')->firstOrFail();
    expect($this->get('/sitemap.xml')->getContent())->toContain('/protect-car-paint-winnipeg-winter/');

    $post->update(['is_published' => false]);

    expect($this->get('/sitemap.xml')->getContent())->not->toContain('/protect-car-paint-winnipeg-winter/');
});

test('robots.txt keeps everyone out until SITE_INDEXABLE is on, and only that changes it', function () {
    config(['site.indexable' => false]);
    $closed = $this->get('/robots.txt')->assertOk();

    expect($closed->getContent())->toBe("User-agent: *\nDisallow: /\n")
        ->and($closed->headers->get('Content-Type'))->toContain('text/plain');

    config(['site.indexable' => true]);
    $open = $this->get('/robots.txt')->assertOk()->getContent();

    expect($open)->toContain('Sitemap: '.rtrim(config('app.url'), '/').'/sitemap.xml')
        ->toContain('Disallow: /admin')
        ->not->toContain("Disallow: /\n");
});

test('pages say noindex while the site is closed, and not once it is open', function () {
    config(['site.indexable' => false]);
    $this->get('/about/')->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee('<meta name="robots" content="noindex, nofollow">', escape: false);

    config(['site.indexable' => true]);
    PageCache::clear();
    $this->get('/about/')->assertHeaderMissing('X-Robots-Tag')->assertDontSee('name="robots"', escape: false);
});

test('robots.txt and the sitemap run no query once the sitemap is cached', function () {
    $this->get('/sitemap.xml');

    DB::enableQueryLog();
    $this->get('/sitemap.xml');
    $this->get('/robots.txt');

    expect(DB::getQueryLog())->toBe([]);
});

test('public pages send the security headers and a strict content policy', function (string $path) {
    $response = $this->get($path);
    $policy = $response->headers->get('Content-Security-Policy');

    $response->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

    expect($response->headers->get('Permissions-Policy'))->toContain('camera=()')->toContain('microphone=()')
        ->and($policy)->toContain("default-src 'self'")
        ->toContain("object-src 'none'")
        ->toContain("frame-ancestors 'self'")
        ->toContain('frame-src https://www.google.com')->not->toContain('instagram.com')->toContain("media-src 'self'")
        ->not->toContain('unsafe-inline')->not->toContain('unsafe-eval');
})->with(['/', '/contact/', '/paint-correction/', '/diy-blog/', '/book-now/', '/no-such-page/', '/robots.txt']);

test('the inline script on every page is allowed by its hash, and nothing else is inline', function (string $path) {
    $html = $this->get($path)->getContent();
    $policy = $this->get($path)->headers->get('Content-Security-Policy');
    $hash = base64_encode(hash('sha256', SecurityHeaders::JS_FLAG_SCRIPT, true));

    preg_match_all('~<script(?![^>]*\ssrc=)(?![^>]*ld\+json)[^>]*>(.*?)</script>~s', $html, $inline);

    expect($policy)->toContain("'sha256-{$hash}'")
        ->and($inline[1])->toBe([SecurityHeaders::JS_FLAG_SCRIPT])
        ->and($html)->not->toMatch('~\sstyle="~')
        ->and($html)->not->toMatch('~\son(click|load|error)=~');
})->with(['/', '/contact/', '/paint-correction/', '/protect-car-paint-winnipeg-winter/', '/book-now/']);

test('the staff area gets the policy that Filament and Livewire need', function () {
    // The redirect to the sign-in page: it carries the same headers, and rendering the
    // sign-in page itself would leave Livewire's asset injection switched on for later tests.
    $policy = $this->get('/admin')->headers->get('Content-Security-Policy');

    expect($policy)->toContain("'unsafe-eval'")->toContain("worker-src 'self' blob:")->toContain("connect-src 'self' blob: data:")->toContain("script-src 'self'")->toContain("frame-ancestors 'self'");
});

test('the strict transport header comes only over HTTPS', function () {
    $this->get('/about/')->assertHeaderMissing('Strict-Transport-Security');

    $this->get('/about/', ['X-Forwarded-Proto' => 'https'])->assertHeader('Strict-Transport-Security', 'max-age=31536000');
});

test('built files are cached for a year and pictures for a week', function () {
    $caddyfile = file_get_contents(base_path('docker/Caddyfile'));

    expect($caddyfile)->toContain('max-age=31536000, immutable')->toContain('@images path /images/*')->toContain('encode zstd br gzip');
});

test('the old WordPress sitemap addresses redirect to the sitemap', function () {
    foreach (['/sitemap_index.xml', '/wp-sitemap.xml'] as $old) {
        $this->get($old)->assertStatus(301)->assertRedirect('/sitemap.xml');
    }
});

test('after launch, other addresses redirect to the one in APP_URL', function () {
    config(['app.url' => 'https://example.test', 'site.redirect_to_app_url' => true]);

    $this->get('http://other.example.org/about/?x=1')->assertStatus(301)->assertRedirect('https://example.test/about/?x=1');
    $this->get('http://www.example.test/')->assertStatus(301)->assertRedirect('https://example.test/');
    $this->get('http://other.example.org/up')->assertOk();
    $this->get('https://example.test/about/')->assertOk();
    expect($this->post('http://other.example.org/subscribe/')->getStatusCode())->not->toBe(301);
});

test('the redirect to APP_URL is off by default', function () {
    $this->get('http://other.example.org/about/')->assertOk();
});
