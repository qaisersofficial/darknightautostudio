<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * Loads the starting content. It only fills empty tables, so running it again,
 * as every deploy does, never overwrites edits made in the admin.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        if (Setting::query()->doesntExist()) {
            Setting::create(File::json(database_path('content/settings.json'), JSON_THROW_ON_ERROR));
        }
    }
}
