<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\InstagramPost;
use App\Models\Page;
use App\Models\Post;
use App\Models\Review;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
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

        // Pages and short texts added in later versions are created; anything
        // already there is never changed.
        foreach ($this->content('pages') as $page) {
            $existing = Page::query()->firstOrCreate(['slug' => $page['slug']], $page);

            // The stored values win over the shipped ones.
            $blocks = array_replace_recursive($page['blocks'] ?? [], $existing->blocks ?? []);

            if ($blocks != ($existing->blocks ?? [])) {
                $existing->update(['blocks' => $blocks]);
            }
        }

        if (Service::query()->doesntExist()) {
            foreach ($this->content('services') as $order => $service) {
                $this->createService($service, $order);
            }
        } else {
            $this->fillServicePages($this->content('services'));
        }

        if (Review::query()->doesntExist()) {
            foreach ($this->content('reviews') as $order => $review) {
                Review::create($review + ['sort_order' => $order]);
            }
        }

        if (Post::query()->doesntExist()) {
            $this->createPosts($this->content('posts'));
        }

        if (InstagramPost::query()->doesntExist()) {
            foreach ($this->content('instagram') as $post) {
                InstagramPost::create($post);
            }
        }
    }

    /** @param  array<string, mixed>  $content */
    private function createPosts(array $content): void
    {
        $categories = [];

        foreach ($content['categories'] as $slug => [$name, $description]) {
            $categories[$slug] = Category::query()->firstOrCreate(['slug' => $slug], ['name' => $name, 'description' => $description]);
        }

        foreach ($content['posts'] as $post) {
            $category = $categories[$post['category']] ?? null;
            unset($post['category']);

            Post::query()->firstOrCreate(['slug' => $post['slug']], array_merge($post, [
                'category_id' => $category?->id,
                'is_published' => true,
                // WordPress dates carry no zone: they are the studio's local time.
                'published_at' => Carbon::parse($post['published_at'], 'America/Winnipeg'),
            ]));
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

    /**
     * Services created before their pages had text get it now. A service that
     * already has a heading is left alone, so admin edits are never overwritten.
     *
     * @param  array<mixed>  $services
     */
    private function fillServicePages(array $services): void
    {
        foreach ($services as $service) {
            $children = $service['children'] ?? [];
            unset($service['children'], $service['on_home'], $service['name']);

            $existing = Service::query()->where('slug', $service['slug'])->whereNull('heading')->first();
            $existing?->update(['summary' => $existing->summary ?? $service['summary'] ?? null] + $service);

            $this->fillServicePages($children);
        }
    }

    /** @return array<mixed> */
    private function content(string $name): array
    {
        return File::json(database_path("content/{$name}.json"), JSON_THROW_ON_ERROR);
    }
}
