<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\Review;
use App\Models\Service;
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
            Setting::create($this->content('settings'));
        }

        if (Page::query()->doesntExist()) {
            foreach ($this->content('pages') as $page) {
                Page::create($page);
            }
        }

        if (Service::query()->doesntExist()) {
            foreach ($this->content('services') as $order => $service) {
                $this->createService($service, $order);
            }
        }

        if (Review::query()->doesntExist()) {
            foreach ($this->content('reviews') as $order => $review) {
                Review::create($review + ['sort_order' => $order]);
            }
        }
    }

    /** @param  array<string, mixed>  $service */
    private function createService(array $service, int $order, ?Service $parent = null): void
    {
        $children = $service['children'] ?? [];
        unset($service['children']);

        $created = Service::create($service + ['sort_order' => $order, 'parent_id' => $parent?->id]);

        foreach ($children as $childOrder => $child) {
            $this->createService($child, $childOrder, $created);
        }
    }

    /** @return array<mixed> */
    private function content(string $name): array
    {
        return File::json(database_path("content/{$name}.json"), JSON_THROW_ON_ERROR);
    }
}
