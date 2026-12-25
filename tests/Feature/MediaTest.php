<?php

use App\Filament\Resources\InstagramPosts\Pages\ManageInstagramPosts;
use App\Filament\Resources\Services\Pages\EditService;
use App\Models\InstagramPost;
use App\Models\Service;
use App\Support\Photo;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(fn () => $this->withoutVite());

/** Every address in a page's src, srcset, poster and href that points at our own media. */
function mediaAddresses(string $html): array
{
    preg_match_all('~(?:src|poster|href)="(/(?:images|video)/[^"]+)"~', $html, $single);
    preg_match_all('~srcset="([^"]+)"~', $html, $sets);

    $fromSets = collect($sets[1])->flatMap(fn (string $set): array => array_map(fn (string $item): string => explode(' ', trim($item))[0], explode(',', $set)));

    return collect($single[1])->merge($fromSets)->unique()->values()->all();
}

test('every picture in the manifest exists in all three formats at every width', function () {
    $manifest = json_decode((string) file_get_contents(public_path('images/manifest.json')), true);

    expect($manifest)->not->toBeEmpty();

    foreach ($manifest as $path => $entry) {
        foreach ($entry['widths'] as $width) {
            foreach (['avif', 'webp', $entry['fallback'] ?? 'jpg'] as $ending) {
                expect(public_path("{$path}-{$width}.{$ending}"))->toBeFile();
            }
        }
    }
});

test('the home page shows the studio’s own videos, with controls, a poster and a written description', function () {
    $html = $this->get('/')->assertOk()->getContent();

    preg_match_all('~<video\b[^>]*>~', $html, $videos);

    expect($videos[0])->toHaveCount(5);

    foreach ($videos[0] as $tag) {
        expect($tag)->toContain(' controls')->toContain('preload="none"')->toContain('poster="/images/work/poster-')
            ->toContain('aria-describedby=')->not->toContain('autoplay')->not->toContain('loop')->not->toContain(' muted');
    }

    $this->get('/')->assertSee('A silent video of a white SUV in a driveway')->assertSee('These videos have no sound and do not start by themselves')
        // The post without a video or picture is switched off.
        ->assertDontSee('Recent work, post 6');
});

test('the home page asks nothing of Instagram, and no media comes from another address', function (string $path) {
    $html = $this->get($path)->assertOk()->getContent();

    expect($html)->not->toContain('data-embed-button" data-src')
        ->and($html)->not->toContain('instagram.com/p/DZobgX5AZ81/embed')
        ->and($html)->not->toMatch('~<iframe[^>]+instagram~i');

    // Posters, pictures and videos all come from this site's own folders.
    preg_match_all('~<(?:img|source|video)\b[^>]*\s(?:src|poster)="(https?:[^"]+)"~', $html, $outside);

    expect($outside[1])->toBe([]);
})->with(['/', '/interior-detailing/', '/headlight-polish/']);

test('every file the pages point to exists', function (string $path) {
    $addresses = mediaAddresses($this->get($path)->assertOk()->getContent());

    expect($addresses)->not->toBeEmpty();

    foreach ($addresses as $address) {
        expect(public_path(ltrim($address, '/')))->toBeFile();
    }
})->with(['/', '/interior-detailing/', '/exterior-detailing/', '/headlight-polish/', '/full-body-wash/']);

test('the hero picture is a decoration with its size set, loaded first and not lazily', function () {
    $html = $this->get('/')->getContent();

    preg_match('~<img[^>]*hero-image[^>]*>~', $html, $hero);

    expect($hero[0])->toContain('alt=""')->toContain('width="720"')->toContain('height="720"')->toContain('fetchpriority="high"')->not->toContain('loading="lazy"')
        ->and($html)->toContain('<link rel="preload" as="image" type="image/avif"')
        ->and($html)->toContain('type="image/avif"')->toContain('type="image/webp"');
});

test('four services have a photo, with a real description, its size and no lazy loading at the top', function (string $path, string $needle) {
    $html = $this->get($path)->assertOk()->getContent();

    preg_match('~<img[^>]*src="/images/work[^>]*>~', $html, $photo);

    expect($photo[0])->toContain('alt="')->toContain($needle)->toContain('height="')->toContain('srcset="')->toContain('sizes="')
        ->and($html)->toContain('<source type="image/avif"')->toContain('<source type="image/webp"')
        ->and($html)->toContain('<meta property="og:image" content="'.rtrim(config('app.url'), '/').'/images/work/');
})->with([
    ['/interior-detailing/', 'white SUV'],
    ['/exterior-detailing/', 'white foam'],
    ['/headlight-polish/', 'headlight lens'],
    ['/full-body-wash/', 'pressure washer'],
]);

test('a service with no honest photo shows none', function (string $path) {
    expect($this->get($path)->assertOk()->getContent())->not->toContain('/images/work/');
})->with(['/seat-shampooing/', '/steam-cleaning/', '/clay-bar-treatment/', '/wheel-washing/', '/exhaust-tip-polishing/', '/engine-detailing/', '/paint-correction/', '/window-tinting/']);

test('a service photo is in the linked data and the sitemap, with a description', function () {
    $html = $this->get('/headlight-polish/')->getContent();

    preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $html, $blocks);
    $service = collect($blocks[1])->map(fn (string $json): array => json_decode($json, true))->firstWhere('@type', 'Service');

    expect($service['image'])->toMatchArray(['@type' => 'ImageObject', 'width' => 720, 'height' => 540])
        ->and($service['image']['url'])->toEndWith('/images/work/headlight-work-720.jpg')
        ->and($service['image']['description'])->toContain('headlight lens');

    $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();

    expect($sitemap)->toContain('xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"')
        ->and($sitemap)->toContain('<image:loc>'.rtrim(config('app.url'), '/').'/images/work/headlight-work-720.jpg</image:loc>')
        ->and($sitemap)->toContain('/images/work/poster-foam-wash-pickup-540.jpg</image:loc>');
    expect(simplexml_load_string($sitemap))->not->toBeFalse();
});

test('a picture with no description is left out of the linked data', function () {
    Service::query()->where('slug', 'headlight-polish')->update(['photo_alt' => null]);

    $html = $this->get('/headlight-polish/')->getContent();

    // The logo is an ImageObject too; the service's own photo must be absent.
    expect($html)->not->toContain('"url":"'.rtrim(config('app.url'), '/').'/images/work/');
});

test('saving a piece of recent work clears the cached page', function () {
    config(['site.cache_pages' => true]);
    $this->get('/')->assertSee('Foam wash on a black pickup');

    InstagramPost::query()->where('shortcode', 'DboS9JWt49j')->firstOrFail()->update(['title' => 'Snow foam on a pickup']);

    $this->get('/')->assertSee('Snow foam on a pickup')->assertDontSee('Foam wash on a black pickup');
});

test('the admin edits a video’s file, caption and description, and checks that the files exist', function () {
    $post = InstagramPost::query()->where('shortcode', 'DboS9JWt49j')->firstOrFail();

    Livewire::actingAs(staff())->test(ManageInstagramPosts::class)
        ->callTableAction('edit', $post, ['video_path' => 'video/work/missing.mp4'])
        ->assertHasTableActionErrors(['video_path']);

    Livewire::actingAs(staff())->test(ManageInstagramPosts::class)
        ->callTableAction('edit', $post, ['image_path' => 'images/work/nothing-here', 'alt_text' => 'x'])
        ->assertHasTableActionErrors(['image_path']);

    Livewire::actingAs(staff())->test(ManageInstagramPosts::class)
        ->callTableAction('edit', $post, ['caption' => 'A new caption', 'alt_text' => 'A black pickup truck on grass.', 'video_path' => 'video/work/foam-wash-pickup.mp4'])
        ->assertHasNoTableActionErrors();

    expect($post->refresh()->caption)->toBe('A new caption');
    $this->get('/')->assertSee('A new caption');
});

test('the admin needs a description for a service photo, and the file must exist', function () {
    $service = Service::query()->where('slug', 'paint-correction')->firstOrFail();

    Livewire::actingAs(staff())->test(EditService::class, ['record' => $service->getRouteKey()])
        ->fillForm(['photo_path' => 'images/work/headlight-work', 'photo_alt' => ''])
        ->call('save')->assertHasFormErrors(['photo_alt']);

    Livewire::actingAs(staff())->test(EditService::class, ['record' => $service->getRouteKey()])
        ->fillForm(['photo_path' => 'images/work/nope', 'photo_alt' => 'Something.'])
        ->call('save')->assertHasFormErrors(['photo_path']);
});

test('Photo refuses paths that leave the images folder or point to other sites', function (string $path) {
    expect(Photo::find($path))->toBeNull();
})->with(['../.env', 'https://example.com/x.jpg', '', 'images/work/does-not-exist']);

test('the privacy and accessibility pages describe pictures, videos and the map accurately', function () {
    $this->get('/accessibility/')->assertSee('every video has its own play and pause button')->assertSee('four seconds')->assertDontSee('Instagram videos');
    $this->get('/privacy-policy/')->assertSee('sends nothing to other companies');
});

test('smooth scrolling is off when the device asks for less motion, and a back-to-top link exists', function () {
    $css = collect(glob(public_path('build/assets/*.css')))->map(fn (string $file): string => (string) file_get_contents($file))->implode('');

    if ($css === '') {
        $this->markTestSkipped('Build the stylesheet first (npm run build).');
    }

    expect($css)->toContain('scroll-behavior:smooth')->toContain('prefers-reduced-motion');
    $this->get('/')->assertSee('href="#top"', escape: false)->assertSee('id="top"', escape: false);
});

test('the migration upgrades a database that still has the old Instagram rows and texts, and leaves edits alone', function () {
    $migration = require database_path('migrations/2026_12_25_000000_add_work_photos_and_videos.php');
    DB::table('services')->where('slug', 'headlight-polish')->update(['photo_path' => null]);
    $migration->down();

    DB::table('instagram_posts')->update(['title' => 'Recent work, post 1', 'is_published' => true]);
    DB::table('instagram_posts')->where('shortcode', 'DboS9JWt49j')->update(['title' => 'Edited by the studio']);

    $home = DB::table('pages')->where('slug', 'home')->first();
    $blocks = json_decode($home->blocks, true);
    $blocks['work']['text'] = 'Take a look at some of our recent work in Winnipeg. Follow Dark Knight Auto Studio on Instagram to see more.';
    $blocks['work']['card_watch'] = 'Our own wording';
    $blocks['work']['card_note'] = 'Instagram’s player is theirs and loads only when you press the button.';
    unset($blocks['hero']['image']);
    DB::table('pages')->where('id', $home->id)->update(['blocks' => json_encode($blocks)]);
    DB::table('pages')->where('slug', 'accessibility')->update(['body' => str_replace('The map on the contact page is made by Google and is controlled by them.', 'Content we embed from other companies, such as Instagram videos and Google Maps, is controlled by them.', DB::table('pages')->where('slug', 'accessibility')->value('body'))]);

    $migration->up();

    $posts = DB::table('instagram_posts')->pluck('title', 'shortcode');
    $blocks = json_decode(DB::table('pages')->where('slug', 'home')->value('blocks'), true);

    expect($posts['Dah0s5GRCg4'])->toBe('White SUV: seats and cargo area')
        ->and($posts['DboS9JWt49j'])->toBe('Edited by the studio')
        ->and(DB::table('instagram_posts')->where('shortcode', 'DboS9JWt49j')->value('video_path'))->toBeNull()
        ->and(DB::table('instagram_posts')->where('shortcode', 'DZobgX5AZ81')->value('is_published'))->toBeFalsy()
        ->and(DB::table('services')->where('slug', 'headlight-polish')->value('photo_path'))->toBe('images/work/headlight-work')
        ->and($blocks['hero']['image'])->toBe('images/work/hero-garage')
        ->and($blocks['work']['text'])->not->toContain('in Winnipeg')
        ->and($blocks['work']['card_watch'])->toBe('Our own wording')
        ->and($blocks['work'])->not->toHaveKey('card_note')
        ->and(DB::table('pages')->where('slug', 'accessibility')->value('body'))->not->toContain('Instagram videos');
});
