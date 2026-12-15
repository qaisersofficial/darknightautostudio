<?php

use App\Models\Page;
use App\Models\Review;
use App\Models\Service;
use App\Models\Setting;
use Database\Seeders\ContentSeeder;

test('running the seeder again keeps edits made in the admin', function () {
    Setting::query()->firstOrFail()->update(['phone' => '+1 (204) 555-0100']);
    Page::query()->where('slug', 'about')->firstOrFail()->update(['heading' => 'Edited']);

    $this->seed(ContentSeeder::class);

    expect(Setting::query()->count())->toBe(1)
        ->and(Setting::query()->firstOrFail()->phone)->toBe('+1 (204) 555-0100')
        ->and(Page::query()->where('slug', 'about')->value('heading'))->toBe('Edited')
        ->and(Page::query()->count())->toBe(5)
        ->and(Service::query()->count())->toBe(12)
        ->and(Review::query()->count())->toBe(3);
});

test('the services menu groups sub-services under their main service, in order', function () {
    $menu = Service::menu();

    expect(array_column($menu, 'name'))->toBe([
        'Interior Detailing', 'Exterior Detailing', 'Headlight Polish', 'Engine Detailing', 'Paint Correction', 'Window Tinting',
    ])
        ->and(array_column($menu[0]['children'], 'url'))->toBe(['/seat-shampooing/', '/steam-cleaning/'])
        ->and($menu[1]['children'])->toHaveCount(4);
});
