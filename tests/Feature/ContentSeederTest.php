<?php

use App\Models\Setting;
use Database\Seeders\ContentSeeder;

test('running the seeder again keeps edits made in the admin', function () {
    Setting::query()->firstOrFail()->update(['phone' => '+1 (204) 555-0100']);

    $this->seed(ContentSeeder::class);

    expect(Setting::query()->count())->toBe(1)
        ->and(Setting::query()->firstOrFail()->phone)->toBe('+1 (204) 555-0100');
});
