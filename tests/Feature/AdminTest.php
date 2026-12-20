<?php

use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Reviews\Pages\ManageReviews;
use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Services\Pages\EditService;
use App\Filament\Resources\Settings\Pages\EditSettings;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Page;
use App\Models\Review;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Support\Media;
use Database\Seeders\ContentSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

const ADMIN_PAGES = ['/admin/bookings', '/admin/services', '/admin/services/create', '/admin/pages', '/admin/reviews', '/admin/settings', '/admin/staff', '/admin/profile', '/admin/posts', '/admin/posts/create', '/admin/categories', '/admin/instagram', '/admin/subscribers', '/admin/accessibility-feedback'];

test('visitors are sent to the sign-in page', function (string $path) {
    $this->get($path)->assertRedirect('/admin/login');
})->with(ADMIN_PAGES);

test('the sign-in page is private and never indexed', function () {
    config(['site.indexable' => true]);

    $this->get('/admin/login')->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('X-Frame-Options', 'DENY');
});

test('an account without two-factor login is made to set it up first', function (string $path) {
    $this->actingAs(User::factory()->create())->get($path)
        ->assertRedirect('/admin/multi-factor-authentication/set-up');
})->with(['/admin/bookings', '/admin/settings', '/admin/staff']);

test('every screen opens for staff', function (string $path) {
    $this->actingAs(staff())->get($path)->assertOk();
})->with(ADMIN_PAGES);

test('the avatar is drawn here, not fetched from another service', function () {
    $this->actingAs(staff())->get('/admin/bookings')->assertOk()->assertDontSee('ui-avatars.com', false);
});

test('the two-factor secret and recovery codes are stored encrypted', function () {
    $user = staff();
    $user->saveAppAuthenticationRecoveryCodes(['recovery-code']);
    $row = DB::table('users')->where('id', $user->id)->first();

    expect($row->app_authentication_secret)->not->toContain('JBSWY3DPEHPK3PXP')
        ->and($row->app_authentication_recovery_codes)->not->toContain('recovery-code')
        ->and($user->fresh()->getAppAuthenticationSecret())->toBe('JBSWY3DPEHPK3PXP')
        ->and($user->toArray())->not->toHaveKeys(['password', 'app_authentication_secret', 'app_authentication_recovery_codes']);
});

test('saving a page changes the public page at once', function () {
    config(['site.cache_pages' => true]);
    $page = Page::query()->where('slug', 'home')->firstOrFail();
    $this->get('/')->assertSee('Car Detailing in Winnipeg');

    Livewire::actingAs(staff())->test(EditPage::class, ['record' => $page->id])
        ->fillForm(['heading' => 'Fresh Heading', 'blocks' => ['hero' => ['tagline' => 'A new tagline']]])
        ->call('save')->assertHasNoFormErrors();

    $this->get('/')->assertSee('Fresh Heading')->assertSee('A new tagline');

    // Texts that weren't touched are all still there.
    $blocks = $page->blocks;
    $blocks['hero']['tagline'] = 'A new tagline';
    expect($page->fresh()->blocks)->toEqual($blocks);
});

test('every page saves unchanged, keeping all its texts', function (string $slug) {
    $page = Page::query()->where('slug', $slug)->firstOrFail();

    Livewire::actingAs(staff())->test(EditPage::class, ['record' => $page->id])
        ->call('save')->assertHasNoFormErrors();

    expect($page->fresh()->only(['heading', 'lead', 'body', 'blocks']))->toEqual($page->only(['heading', 'lead', 'body', 'blocks']));
})->with(['home', 'about', 'contact', 'privacy-policy', 'accessibility', 'book-now', 'diy-blog', 'search', 'subscribe']);

test('a second main heading and an emptied text are refused', function () {
    $page = Page::query()->where('slug', 'home')->firstOrFail();

    Livewire::actingAs(staff())->test(EditPage::class, ['record' => $page->id])
        ->fillForm(['body' => "# Another H1\n\nText", 'blocks' => ['hero' => ['tagline' => '']]])
        ->call('save')->assertHasFormErrors(['body', 'blocks.hero.tagline' => 'required']);
});

test('every service saves unchanged', function (string $path) {
    $service = Service::query()->where('slug', trim($path, '/'))->firstOrFail();
    $fields = ['slug', 'parent_id', 'template', 'name', 'heading', 'tagline', 'intro', 'summary', 'seo_title', 'description', 'duration', 'price', 'included', 'features', 'faqs', 'on_home', 'sort_order'];

    Livewire::actingAs(staff())->test(EditService::class, ['record' => $service->id])
        ->call('save')->assertHasNoFormErrors();

    $saved = $service->fresh();

    expect($saved->only($fields))->toEqual($service->only($fields))
        ->and($saved->block('closing.heading'))->toBe($service->block('closing.heading'))
        ->and($saved->block('faq.heading'))->toBe($service->block('faq.heading'))
        ->and($saved->whatsappMessage('book'))->toBe($service->whatsappMessage('book'))
        ->and($saved->gallery ?? [])->toBe([]);

    $this->get($path)->assertOk();
})->with(SERVICE_PAGES);

test('a new service gets a page and a place in the menu', function () {
    config(['site.cache_pages' => true]);
    $this->get('/about/')->assertDontSee('Odour Removal');

    Livewire::actingAs(staff())->test(CreateService::class)
        ->fillForm(['name' => 'Odour Removal', 'slug' => 'odour-removal', 'heading' => 'Odour Removal in Winnipeg', 'price' => '$80'])
        ->call('create')->assertHasNoFormErrors();

    $this->get('/about/')->assertSee('Odour Removal');
    $this->get('/odour-removal/')->assertOk()->assertSee('Odour Removal in Winnipeg')->assertSee('$80');
});

test('a service cannot take an address that is used', function (string $slug) {
    Livewire::actingAs(staff())->test(CreateService::class)
        ->fillForm(['name' => 'Copy', 'slug' => $slug, 'heading' => 'Copy'])
        ->call('create')->assertHasFormErrors(['slug']);
})->with(['window-tinting', 'admin', 'book-now', 'Not A Slug']);

test('an uploaded photo is stored, described and served', function () {
    Storage::fake(Media::DISK);
    $service = Service::query()->where('slug', 'window-tinting')->firstOrFail();

    Livewire::actingAs(staff())->test(EditService::class, ['record' => $service->id])
        ->fillForm(['gallery' => [['file' => [UploadedFile::fake()->image('car.jpg', 40, 30)], 'alt' => 'A tinted rear window']]])
        ->call('save')->assertHasNoFormErrors();

    $photo = $service->fresh()->gallery[0];

    expect($photo['src'])->toStartWith('/media/gallery/')
        ->and($photo)->toMatchArray(['alt' => 'A tinted rear window', 'width' => 40, 'height' => 30]);
    $this->get('/window-tinting/')->assertSee('A tinted rear window')->assertSee($photo['src']);
    expect($this->get($photo['src'])->assertOk()->headers->get('Cache-Control'))->toContain('immutable');

    // Saving again keeps the photo.
    Livewire::actingAs(staff())->test(EditService::class, ['record' => $service->id])
        ->call('save')->assertHasNoFormErrors();
    expect($service->fresh()->gallery[0])->toMatchArray($photo);
});

test('a photo needs a description', function () {
    Storage::fake(Media::DISK);
    $service = Service::query()->where('slug', 'window-tinting')->firstOrFail();

    Livewire::actingAs(staff())->test(EditService::class, ['record' => $service->id])
        ->fillForm(['gallery' => [['file' => [UploadedFile::fake()->image('car.jpg')], 'alt' => '']]])
        ->call('save')->assertHasFormErrors();
});

test('uploads are off where the files would be lost', function () {
    app()->detectEnvironment(fn (): string => 'production');
    expect(Media::canUpload())->toBeFalse();

    config(['filesystems.disks.media.driver' => 's3', 'filesystems.disks.media.key' => 'key', 'filesystems.disks.media.bucket' => 'media']);
    expect(Media::canUpload())->toBeTrue();
});

test('only gallery files can be fetched', function () {
    Storage::fake(Media::DISK);
    Media::disk()->put('secret.txt', 'no');

    $this->get('/media/secret.txt')->assertNotFound();
    $this->get('/media/gallery/missing.jpg')->assertNotFound();
});

test('a review added in the admin shows on the home page', function () {
    config(['site.cache_pages' => true]);
    $this->get('/')->assertDontSee('Sam Tester');

    Livewire::actingAs(staff())->test(ManageReviews::class)
        ->callAction('create', ['author' => 'Sam Tester', 'body' => 'Spotless.', 'sort_order' => 0, 'is_published' => true])
        ->assertHasNoActionErrors();

    $this->get('/')->assertSee('Sam Tester');

    $review = Review::query()->where('author', 'Sam Tester')->firstOrFail();
    Livewire::actingAs(staff())->test(ManageReviews::class)->callAction(TestAction::make('delete')->table($review));

    $this->get('/')->assertDontSee('Sam Tester');
});

test('saving the business details keeps the booking inbox and updates the site', function () {
    config(['site.cache_pages' => true]);
    $this->get('/about/')->assertSee('+1 (431) 688-9189');

    Livewire::actingAs(staff())->test(EditSettings::class)
        ->assertFormSet(['booking_email' => 'qaisers.official@gmail.com'])
        ->fillForm(['phone' => '+1 (204) 555-0100'])
        ->call('save')->assertHasNoFormErrors();

    expect(Setting::query()->firstOrFail()->booking_email)->toBe('qaisers.official@gmail.com');
    $this->get('/about/')->assertSee('+1 (204) 555-0100');
});

test('staff can add an account, but not delete their own', function () {
    $user = staff();

    Livewire::actingAs($user)->test(ManageUsers::class)
        ->assertActionHidden(TestAction::make('delete')->table($user))
        ->callAction('create', ['name' => 'Second', 'email' => 'second@example.com', 'password' => 'short'])
        ->assertHasActionErrors(['password']);

    Livewire::actingAs($user)->test(ManageUsers::class)
        ->callAction('create', ['name' => 'Second', 'email' => 'second@example.com', 'password' => 'long-enough-password'])
        ->assertHasNoActionErrors();

    expect(Hash::check('long-enough-password', User::query()->where('email', 'second@example.com')->value('password')))->toBeTrue();
});

test('staff can reset another account’s two-factor login', function () {
    $other = staff();

    Livewire::actingAs(staff())->test(ManageUsers::class)->callAction(TestAction::make('resetTwoFactor')->table($other));

    expect($other->fresh()->app_authentication_secret)->toBeNull();
});

test('the command creates an account without ever taking the password as an option', function () {
    $this->artisan('admin:create')
        ->expectsQuestion('Email address', 'owner@example.com')
        ->expectsQuestion('Name', 'Owner')
        ->expectsQuestion('Password (at least 12 characters)', 'long-enough-password')
        ->expectsQuestion('The same password again', 'long-enough-password')
        ->doesntExpectOutputToContain('long-enough-password')
        ->assertSuccessful();

    expect(Hash::check('long-enough-password', User::query()->where('email', 'owner@example.com')->value('password')))->toBeTrue()
        ->and(array_keys(Artisan::all()['admin:create']->getDefinition()->getOptions()))->not->toContain('password')
        ->and(array_keys(Artisan::all()['admin:create']->getDefinition()->getArguments()))->not->toContain('password');
});

test('the command refuses a short or mistyped password', function (string $first, string $second) {
    $command = $this->artisan('admin:create')
        ->expectsQuestion('Email address', 'owner@example.com')
        ->expectsQuestion('Name', 'Owner')
        ->expectsQuestion('Password (at least 12 characters)', $first);

    if (strlen($first) >= 12) {
        $command->expectsQuestion('The same password again', $second);
    }

    $command->assertFailed()->run();

    expect(User::query()->count())->toBe(0);
})->with([['short', 'short'], ['long-enough-password', 'another-password-here']]);

test('the command can get a locked-out account back in', function () {
    $user = staff();

    $this->artisan('admin:create')
        ->expectsQuestion('Email address', strtoupper($user->email))
        ->expectsConfirmation('This account exists. Set a new password and turn off its two-factor login?', 'yes')
        ->expectsQuestion('Password (at least 12 characters)', 'a-brand-new-password')
        ->expectsQuestion('The same password again', 'a-brand-new-password')
        ->assertSuccessful();

    expect($user->fresh()->app_authentication_secret)->toBeNull()
        ->and(Hash::check('a-brand-new-password', $user->fresh()->password))->toBeTrue()
        ->and(User::query()->count())->toBe(1);
});

test('the seeder adds texts that are new, and leaves edited ones alone', function () {
    $page = Page::query()->where('slug', 'book-now')->firstOrFail();
    $blocks = $page->blocks;
    $blocks['email']['signoff'] = 'Our own signoff';
    unset($blocks['email']['confirmed_subject']);
    $page->update(['blocks' => $blocks]);

    $this->seed(ContentSeeder::class);

    expect($page->fresh()->block('email.signoff'))->toBe('Our own signoff')
        ->and($page->fresh()->block('email.confirmed_subject'))->toContain('confirmed');
});
