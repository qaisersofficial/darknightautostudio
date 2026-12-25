<?php

use App\Support\PageCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * The studio's own pictures and videos, kept in public/ and listed in the
 * database so they can be edited in the admin. "Recent work" no longer loads
 * Instagram's player, and four service pages get a photo.
 *
 * The seeder only fills empty tables, so the live rows and texts are updated
 * here, and only where nobody has edited them.
 */
return new class extends Migration
{
    /** Short texts on the home page: key => [old text, new text]. */
    private const array HOME_TEXTS = [
        'work.text' => [
            'Take a look at some of our recent work in Winnipeg. Follow Dark Knight Auto Studio on Instagram to see more.',
            'Take a look at some of our recent work. Follow Dark Knight Auto Studio on Instagram to see more.',
        ],
        'work.card_watch' => ['Watch on Instagram', 'See this post on Instagram'],
    ];

    /** Texts for the pages that describe how pictures and videos are served. */
    private const array EDITS = [
        'privacy-policy' => [
            ['so that it does not appear again.', 'so that it does not appear again. The pictures and videos on our pages come from our own address, so viewing them sends nothing to other companies.'],
        ],
        'accessibility' => [
            ['A few small movements, such as sections sliding into view, stop when', 'A few small movements, such as sections sliding into view and the picture at the top of the home page drifting slowly for four seconds, stop when'],
            ['Content we embed from other companies, such as Instagram videos and Google Maps, is controlled by them. It loads only when you press its button, and we also give the same information as text and a plain link.', 'The map on the contact page is made by Google and is controlled by them. It loads only when you press its button, and we also give the same information as text and a plain link. The pictures and videos of our work are kept on this website itself. Each has a written description, the videos have no sound and do not start by themselves, and every video has its own play and pause button.'],
        ],
    ];

    public function up(): void
    {
        Schema::table('instagram_posts', function (Blueprint $table) {
            $table->string('image_path')->nullable();
            $table->string('video_path')->nullable();
            $table->string('alt_text', 300)->nullable();
            $table->string('caption', 200)->nullable();
        });

        Schema::table('services', function (Blueprint $table) {
            $table->string('photo_path')->nullable();
            $table->string('photo_alt', 300)->nullable();
        });

        $this->fillPosts();
        $this->fillServices(File::json(database_path('content/services.json'), JSON_THROW_ON_ERROR));
        $this->updateHome();
        $this->updatePages();

        PageCache::clear();
    }

    public function down(): void
    {
        Schema::table('instagram_posts', function (Blueprint $table) {
            $table->dropColumn(['image_path', 'video_path', 'alt_text', 'caption']);
        });

        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['photo_path', 'photo_alt']);
        });
    }

    private function fillPosts(): void
    {
        foreach (File::json(database_path('content/instagram.json'), JSON_THROW_ON_ERROR) as $post) {
            $row = DB::table('instagram_posts')->where('shortcode', $post['shortcode'])->first();

            // Only the starting text ("Recent work, post 1") is replaced.
            if ($row === null || ! str_starts_with((string) $row->title, 'Recent work, post ')) {
                continue;
            }

            DB::table('instagram_posts')->where('id', $row->id)->update([
                'title' => $post['title'],
                'description' => $post['description'],
                'caption' => $post['caption'],
                'alt_text' => $post['alt_text'],
                'image_path' => $post['image_path'],
                'video_path' => $post['video_path'],
                // A post with no picture or video of its own has nothing to show.
                'is_published' => $post['video_path'] !== null,
                'updated_at' => now(),
            ]);
        }
    }

    /** @param  array<mixed>  $services */
    private function fillServices(array $services): void
    {
        foreach ($services as $service) {
            if (isset($service['photo_path'])) {
                DB::table('services')->where('slug', $service['slug'])->whereNull('photo_path')->update([
                    'photo_path' => $service['photo_path'],
                    'photo_alt' => $service['photo_alt'],
                    'updated_at' => now(),
                ]);
            }

            $this->fillServices($service['children'] ?? []);
        }
    }

    private function updateHome(): void
    {
        $page = DB::table('pages')->where('slug', 'home')->first();

        if ($page === null) {
            return;
        }

        $blocks = json_decode((string) $page->blocks, true) ?: [];

        foreach (self::HOME_TEXTS as $key => [$old, $new]) {
            if (Arr::get($blocks, $key) === $old) {
                Arr::set($blocks, $key, $new);
            }
        }

        if (! Arr::has($blocks, 'hero.image')) {
            Arr::set($blocks, 'hero.image', 'images/work/hero-garage');
        }

        if (! Arr::has($blocks, 'work.video_note')) {
            Arr::set($blocks, 'work.video_note', 'These videos have no sound and do not start by themselves. Press play to watch, and press pause to stop.');
        }

        // The Instagram player is gone, so its texts are too, unless they were changed.
        foreach (['work.card_show' => 'Show this post on this page', 'work.card_note' => 'Instagram’s player is theirs and loads only when you press the button.', 'work.card_frame' => 'Instagram post:'] as $key => $old) {
            if (Arr::get($blocks, $key) === $old) {
                Arr::forget($blocks, $key);
            }
        }

        DB::table('pages')->where('id', $page->id)->update(['blocks' => json_encode($blocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'updated_at' => now()]);
    }

    private function updatePages(): void
    {
        foreach (self::EDITS as $slug => $edits) {
            $page = DB::table('pages')->where('slug', $slug)->first();

            if ($page === null) {
                continue;
            }

            $body = (string) $page->body;

            foreach ($edits as [$old, $new]) {
                // Skipped when the text was edited, or already has the change.
                if (str_contains($body, $old) && ! str_contains($body, $new)) {
                    $body = str_replace($old, $new, $body);
                }
            }

            if ($body !== $page->body) {
                $lead = str_replace('December 21, 2026', 'December 25, 2026', (string) $page->lead);
                DB::table('pages')->where('id', $page->id)->update(['body' => $body, 'lead' => $lead, 'updated_at' => now()]);
            }
        }
    }
};
