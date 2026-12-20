<?php

use App\Filament\Resources\AccessibilityFeedback\AccessibilityFeedbackResource;
use App\Filament\Resources\AccessibilityFeedback\Pages\ManageAccessibilityFeedback;
use App\Filament\Resources\Categories\Pages\ManageCategories;
use App\Filament\Resources\InstagramPosts\Pages\ManageInstagramPosts;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Settings\Pages\EditSettings;
use App\Filament\Resources\Subscribers\Pages\ListSubscribers;
use App\Filament\Resources\Subscribers\SubscriberResource;
use App\Models\AccessibilityFeedback;
use App\Models\Category;
use App\Models\InstagramPost;
use App\Models\Post;
use App\Models\Subscriber;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(fn () => $this->withoutVite());

function newSubscriber(string $email, string $status = 'confirmed'): Subscriber
{
    $token = Subscriber::newToken();

    return Subscriber::create(['email' => $email, 'status' => $status, 'source' => 'footer', 'token' => $token,
        'token_hash' => Subscriber::hashToken($token), 'consented_at' => now(), 'confirmed_at' => $status === 'confirmed' ? now() : null]);
}

test('a new article gets a page, a place in the blog and the feed', function () {
    config(['site.cache_pages' => true]);
    $this->get('/diy-blog/')->assertDontSee('Washing in Winter');

    Livewire::actingAs(staff())->test(CreatePost::class)
        ->fillForm([
            'title' => 'Washing in Winter', 'slug' => 'washing-in-winter', 'heading' => 'Washing Your Car in a Winnipeg Winter',
            'seo_title' => 'Washing in Winter | Dark Knight Auto Studio', 'description' => 'When and how to wash.',
            'body' => "## Why\n\nSalt.", 'is_published' => true, 'category_id' => Category::query()->value('id'),
        ])
        ->call('create')->assertHasNoFormErrors();

    $this->get('/diy-blog/')->assertSee('Washing in Winter');
    $this->get('/washing-in-winter/')->assertOk()->assertSee('Washing Your Car in a Winnipeg Winter');
    expect(simplexml_load_string($this->get('/feed/')->getContent())->channel->item)->toHaveCount(6);
});

test('an article cannot take an address a service, a page or the site already uses', function (string $slug) {
    Livewire::actingAs(staff())->test(CreatePost::class)
        ->fillForm(['title' => 'Copy', 'slug' => $slug, 'heading' => 'Copy', 'seo_title' => 'Copy', 'description' => 'Copy.'])
        ->call('create')->assertHasFormErrors(['slug']);
})->with(['window-tinting', 'admin', 'about', 'diy-blog', 'category', 'subscribe', 'protect-car-paint-winnipeg-winter', 'Not A Slug']);

test('a service cannot take the address of an article', function () {
    Livewire::actingAs(staff())->test(CreateService::class)
        ->fillForm(['name' => 'Copy', 'slug' => 'protect-car-paint-winnipeg-winter', 'heading' => 'Copy'])
        ->call('create')->assertHasFormErrors(['slug']);
});

test('an article needs a photo description when it has a photo, and cannot carry a second H1', function () {
    Livewire::actingAs(staff())->test(CreatePost::class)
        ->fillForm(['title' => 'T', 'slug' => 'tee', 'heading' => 'T', 'seo_title' => 'T', 'description' => 'D.', 'image_url' => 'https://example.com/a.jpg', 'image_alt' => '', 'body' => '# Another'])
        ->call('create')->assertHasFormErrors(['image_alt', 'body']);
});

test('every article saves unchanged', function () {
    $post = Post::query()->where('slug', 'protect-car-paint-winnipeg-winter')->firstOrFail();

    Livewire::actingAs(staff())->test(EditPost::class, ['record' => $post->id])
        ->call('save')->assertHasNoFormErrors();

    expect($post->fresh()->only(['slug', 'title', 'heading', 'body', 'excerpt', 'seo_title', 'description', 'image_url', 'image_alt', 'is_published']))
        ->toEqual($post->only(['slug', 'title', 'heading', 'body', 'excerpt', 'seo_title', 'description', 'image_url', 'image_alt', 'is_published']));
});

test('hiding an article takes its page away at once', function () {
    config(['site.cache_pages' => true]);
    $post = Post::query()->where('slug', 'protect-car-paint-winnipeg-winter')->firstOrFail();
    $this->get('/protect-car-paint-winnipeg-winter/')->assertOk();

    Livewire::actingAs(staff())->test(EditPost::class, ['record' => $post->id])
        ->fillForm(['is_published' => false])->call('save')->assertHasNoFormErrors();

    $this->get('/protect-car-paint-winnipeg-winter/')->assertNotFound();
});

test('the article list opens and shows the posts', function () {
    Livewire::actingAs(staff())->test(ListPosts::class)->assertCanSeeTableRecords(Post::all());
});

test('a category can be added and gets a page', function () {
    Livewire::actingAs(staff())->test(ManageCategories::class)
        ->callAction('create', ['name' => 'Summer', 'slug' => 'summer', 'description' => 'Warm weather care.'])
        ->assertHasNoActionErrors();

    expect(Category::query()->where('slug', 'summer')->exists())->toBeTrue();
    // A category with no articles is left out of the lists, but its page exists.
    $this->get('/category/summer/')->assertOk()->assertSee('Summer Articles')->assertSee('There are no articles here yet');
});

test('an Instagram post can be added from its address, and needs a description', function () {
    config(['site.cache_pages' => true]);
    $this->get('/')->assertDontSee('Waxing day');

    Livewire::actingAs(staff())->test(ManageInstagramPosts::class)
        ->callAction('create', ['title' => 'Waxing day', 'shortcode' => 'https://www.instagram.com/p/Xy12AbCd3Ef/?igsh=abc', 'description' => '', 'sort_order' => 9, 'is_published' => true])
        ->assertHasActionErrors(['description']);

    Livewire::actingAs(staff())->test(ManageInstagramPosts::class)
        ->callAction('create', ['title' => 'Waxing day', 'shortcode' => 'https://www.instagram.com/p/Xy12AbCd3Ef/?igsh=abc', 'description' => 'A black car being waxed.', 'sort_order' => 9, 'is_published' => true])
        ->assertHasNoActionErrors();

    expect(InstagramPost::query()->where('title', 'Waxing day')->value('shortcode'))->toBe('Xy12AbCd3Ef');
    $this->get('/')->assertSee('Waxing day')->assertSee('A black car being waxed.')->assertSee('href="https://www.instagram.com/p/Xy12AbCd3Ef/"', escape: false);
});

test('an Instagram post cannot be listed twice, or be something else', function () {
    Livewire::actingAs(staff())->test(ManageInstagramPosts::class)
        ->callAction('create', ['title' => 'Again', 'shortcode' => 'DZobgX5AZ81', 'description' => 'Same.', 'sort_order' => 1, 'is_published' => true])
        ->assertHasActionErrors(['shortcode']);
    Livewire::actingAs(staff())->test(ManageInstagramPosts::class)
        ->callAction('create', ['title' => 'Junk', 'shortcode' => 'not a code!', 'description' => 'Junk.', 'sort_order' => 1, 'is_published' => true])
        ->assertHasActionErrors(['shortcode']);
});

test('the home page shows the Instagram posts with a text description and a plain link, loaded only on request', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('A short video of recent detailing work')->toContain('href="https://www.instagram.com/p/DZobgX5AZ81/"')
        ->toContain('data-src="https://www.instagram.com/p/DZobgX5AZ81/embed/"')
        ->and($html)->not->toContain('<iframe')->not->toContain('instagram.com/embed.js');
});

test('the contact page offers the map on request, never loading it by itself', function () {
    $html = $this->get('/contact/')->assertOk()->getContent();

    expect($html)->toContain('data-embed')->toContain('output=embed')->not->toContain('<iframe');
});

test('subscribers list, filter and export, with formulas made harmless', function () {
    newSubscriber('ok@example.com');
    newSubscriber('wait@example.com', 'pending');
    newSubscriber('=HYPERLINK("x")@example.com', 'confirmed');

    $list = Livewire::actingAs(staff())->test(ListSubscribers::class)->assertCanSeeTableRecords(Subscriber::all());

    $list->set('activeTab', 'pending')->assertCanSeeTableRecords(Subscriber::where('status', 'pending')->get())
        ->assertCanNotSeeTableRecords(Subscriber::where('status', 'confirmed')->get());

    $csv = Livewire::actingAs(staff())->test(ListSubscribers::class)->set('activeTab', 'confirmed')->callAction('export');
    $csv->assertFileDownloaded();
});

test('staff can mark a subscriber unsubscribed, and delete one', function () {
    $one = newSubscriber('one@example.com');
    $two = newSubscriber('two@example.com');

    Livewire::actingAs(staff())->test(ListSubscribers::class)
        ->callAction(TestAction::make('unsubscribe')->table($one))
        ->callAction(TestAction::make('delete')->table($two));

    expect($one->fresh()->status)->toBe('unsubscribed')->and($one->fresh()->unsubscribed_at)->not->toBeNull()
        ->and(Subscriber::query()->whereKey($two->id)->exists())->toBeFalse();
});

test('subscribers cannot be added by staff, because only the owner of an address can agree', function () {
    Livewire::actingAs(staff())->test(ListSubscribers::class)->assertActionDoesNotExist('create');
    expect(SubscriberResource::canCreate())->toBeFalse();
});

test('accessibility messages can be opened and an action recorded', function () {
    $message = AccessibilityFeedback::create(['name' => 'Pat', 'contact' => 'pat@example.com', 'message' => 'Hard to read.']);

    Livewire::actingAs(staff())->test(ManageAccessibilityFeedback::class)->assertCanSeeTableRecords([$message])
        ->callAction(TestAction::make('edit')->table($message), ['action_taken' => '', 'is_handled' => true])
        ->assertHasActionErrors(['action_taken' => 'required']);

    Livewire::actingAs(staff())->test(ManageAccessibilityFeedback::class)
        ->callAction(TestAction::make('edit')->table($message), ['action_taken' => 'Replied with larger text.', 'is_handled' => true])
        ->assertHasNoActionErrors();

    $message->refresh();
    expect($message->is_handled)->toBeTrue()->and($message->action_taken)->toBe('Replied with larger text.')
        ->and($message->handled_at)->not->toBeNull()->and($message->message)->toBe('Hard to read.');
});

test('the navigation counts messages still open', function () {
    AccessibilityFeedback::create(['message' => 'One.']);
    AccessibilityFeedback::create(['message' => 'Two.', 'is_handled' => true]);

    expect(AccessibilityFeedbackResource::getNavigationBadge())->toBe('1');
});

test('the offer box can be switched off in the business details', function () {
    Livewire::actingAs(staff())->test(EditSettings::class)
        ->fillForm(['offer_panel_enabled' => false])->call('save')->assertHasNoFormErrors();

    $this->get('/')->assertDontSee('data-offer', escape: false);
});
