<?php

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Support\PageCache;
use Database\Seeders\ContentSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => $this->withoutVite());

test('the five WordPress posts keep their addresses and each has one H1 and its own title and description', function (string $path) {
    $html = $this->get($path)->assertOk()->getContent();

    preg_match('~<title>(.*?)</title>~s', $html, $title);
    preg_match('~<meta name="description" content="([^"]+)">~', $html, $description);

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($title[1])->toContain('Dark Knight Auto Studio')
        ->and($description[1])->not->toBe('')
        ->and($html)->toContain('<time datetime=')
        ->and($html)->toContain('alt="');
})->with(BLOG_POSTS);

test('post text is clean: no studio name misspelled, no unconfirmed services, no dead links', function (string $path) {
    $html = $this->get($path)->assertOk()->getContent();

    expect($html)->not->toContain('Dark Night')
        ->and(strtolower(strip_tags($html)))->not->toContain('ceramic')
        ->and(strtolower(strip_tags($html)))->not->toContain('mobile car')
        ->and(strtolower(strip_tags($html)))->not->toContain('99.9')
        ->and($html)->not->toContain('href="/services/"')
        ->and($html)->not->toContain('href="/contact-us/"');
})->with(BLOG_POSTS);

test('every internal link in a post leads somewhere', function () {
    foreach (BLOG_POSTS as $path) {
        preg_match_all('~<main.*?</main>~s', $this->get($path)->getContent(), $main);
        preg_match_all('~href="(/[^"#]*)"~', $main[0][0], $links);

        foreach (array_unique($links[1]) as $link) {
            $this->get($link)->assertSuccessful();
        }
    }
});

test('posts with comparison tables show them in a box that scrolls and can be reached by keyboard', function () {
    $html = $this->get('/buying-selling-or-keeping-a-car-why-detailing-holds-the-key/')->getContent();

    expect($html)->toContain('<div class="table-scroll" role="region" aria-label="Table, scrolls sideways" tabindex="0"><table>')
        ->and($html)->toContain('<th>');
});

test('the blog lists every published post, newest first, with the categories', function () {
    $html = $this->get('/diy-blog/')->assertOk()->assertSee('DIY Car Care Blog for Winnipeg Drivers')->getContent();

    foreach (BLOG_POSTS as $path) {
        expect($html)->toContain('href="'.$path.'"');
    }
    expect($html)->toContain('href="/category/winter/"')->toContain('href="/category/detailing/"')
        ->and(strpos($html, 'Interior Car Cleaning in Winnipeg'))->toBeLessThan(strpos($html, 'Protecting Your Car’s Paint'));
});

test('a category page lists only its posts', function () {
    $this->get('/category/winter/')->assertOk()
        ->assertSee('Winter Articles')
        ->assertSee('href="/protect-car-paint-winnipeg-winter/"', escape: false)
        ->assertDontSee('href="/buying-selling-or-keeping-a-car-why-detailing-holds-the-key/"', escape: false);
    $this->get('/category/nothing/')->assertNotFound();
});

test('a hidden post and an unknown address are both "not found"', function () {
    Post::query()->where('slug', 'protect-car-paint-winnipeg-winter')->update(['is_published' => false]);
    PageCache::clear();

    $this->get('/protect-car-paint-winnipeg-winter/')->assertNotFound();
    $this->get('/diy-blog/')->assertDontSee('protect-car-paint-winnipeg-winter');
    $this->get('/no-such-post/')->assertNotFound();
});

test('a service keeps its address when a post uses the same words', function () {
    $this->get('/window-tinting/')->assertOk()->assertSee('Window Tinting');
});

test('the old WordPress address that redirected still redirects, with its ending slash', function () {
    $this->get('/top-rated-auto-detailing-near-you/')->assertStatus(301)
        ->assertHeader('Location', '/top-rated-auto-detailing-near-you-dark-knight-auto-studio/');
});

test('saving a post clears the cached pages and shows it at once', function () {
    config(['site.cache_pages' => true]);
    $this->get('/diy-blog/')->assertDontSee('Fresh Title');
    $this->get('/fresh-article/')->assertNotFound();

    Post::create(['slug' => 'fresh-article', 'title' => 'Fresh Title', 'heading' => 'Fresh Title', 'seo_title' => 'Fresh | Dark Knight Auto Studio',
        'description' => 'Fresh.', 'body' => "## Hello\n\nText", 'is_published' => true, 'published_at' => now()]);

    $this->get('/diy-blog/')->assertSee('Fresh Title');
    $this->get('/fresh-article/')->assertOk()->assertSee('Fresh Title');
});

test('raw HTML and unsafe links in a post are not passed on', function () {
    $post = Post::query()->firstOrFail();
    $post->update(['body' => "<script>alert(1)</script>\n\n[bad](javascript:alert(1)) and **ok**"]);

    $html = $post->fresh()->bodyHtml();

    expect($html)->not->toContain('<script')->not->toContain('javascript:')->toContain('<strong>ok</strong>');
});

test('the feed lists the posts with links built from the site address, not the request', function () {
    config(['app.url' => 'https://www.example.test']);
    PageCache::clear();

    $response = $this->get('/feed/', ['Host' => 'evil.example'])->assertOk();
    $xml = simplexml_load_string($response->getContent());

    expect($response->headers->get('Content-Type'))->toContain('application/rss+xml')
        ->and(count($xml->channel->item))->toBe(5)
        ->and((string) $xml->channel->item[0]->link)->toStartWith('https://www.example.test/')->toEndWith('/')
        ->and($response->getContent())->not->toContain('evil.example');
});

test('the feed is found from every page', function () {
    $this->get('/about/')->assertSee('<link rel="alternate" type="application/rss+xml"', escape: false)->assertSee('href="/feed/"', escape: false);
});

test('search finds services and articles, and treats % and _ as plain letters', function () {
    $this->get('/search/?q=headlight')->assertOk()->assertSee('Headlight Polish')->assertSee('Results for')
        ->assertHeaderMissing('Set-Cookie');
    $this->get('/search/?q=salt')->assertOk()->assertSee('href="/protect-car-paint-winnipeg-winter/"', escape: false);
    $this->get('/search/?q=%25%25')->assertOk()->assertSee('Nothing matched');
    $this->get('/search/?q=_')->assertOk()->assertSee('Type at least two letters');
    $this->get('/search/?q=__')->assertOk()->assertSee('Nothing matched');
    $this->get('/search/?q=zzzzqq')->assertOk()->assertSee('Nothing matched “zzzzqq”', escape: false);
});

test('search results are never cached and not indexed', function () {
    config(['site.cache_pages' => true, 'site.indexable' => true]);

    $this->get('/search/?q=salt')->assertSee('noindex', escape: false);
    $first = $this->get('/search/?q=tint')->getContent();
    $second = $this->get('/search/?q=salt')->getContent();

    expect($first)->not->toBe($second);
});

test('search is limited per visitor', function () {
    foreach (range(1, 30) as $i) {
        $this->get('/search/?q=tint')->assertOk();
    }

    $this->get('/search/?q=tint')->assertOk()->assertSee('Too many searches');
});

test('the "not found" page offers a search box', function () {
    $this->get('/no-such-page/')->assertNotFound()->assertSee('role="search"', escape: false)->assertSee('action="/search/"', escape: false);
});

test('every page has a search form in the footer', function () {
    $this->get('/about/')->assertSee('id="footer-search"', escape: false);
});

test('the seeder fills posts once, keeps edits, and never duplicates', function () {
    expect(Post::query()->count())->toBe(5)->and(Category::query()->count())->toBe(2);

    Post::query()->where('slug', 'protect-car-paint-winnipeg-winter')->update(['title' => 'My edit']);
    (new ContentSeeder)->run();

    expect(Post::query()->count())->toBe(5)
        ->and(Post::query()->where('slug', 'protect-car-paint-winnipeg-winter')->value('title'))->toBe('My edit');
});

test('the seeder adds the new pages to a database that has none of them', function () {
    Page::query()->whereIn('slug', ['diy-blog', 'search', 'subscribe'])->delete();
    Post::query()->delete();
    (new ContentSeeder)->run();

    expect(Page::query()->whereIn('slug', ['diy-blog', 'search', 'subscribe'])->count())->toBe(3);
});

test('a post address cannot be taken by a service, and the other way round', function () {
    $service = Service::query()->first();

    expect(Post::existsAt($service->slug))->toBeFalse()
        ->and(DB::table('posts')->whereIn('slug', DB::table('services')->pluck('slug'))->count())->toBe(0);
});
