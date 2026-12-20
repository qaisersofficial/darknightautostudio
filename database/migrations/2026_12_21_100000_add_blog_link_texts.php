<?php

use App\Support\PageCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Two headings for links between posts and services. The seeder only fills
 * empty tables, so the live blog page gets them here, and only where they are
 * not already set.
 */
return new class extends Migration
{
    private const array TEXTS = [
        'post.services' => 'Our detailing services',
        'service.blog' => 'From our DIY blog',
    ];

    public function up(): void
    {
        $page = DB::table('pages')->where('slug', 'diy-blog')->first();

        if ($page === null) {
            return;
        }

        $blocks = json_decode((string) $page->blocks, true) ?: [];

        foreach (self::TEXTS as $key => $text) {
            if (! Arr::has($blocks, $key)) {
                Arr::set($blocks, $key, $text);
            }
        }

        DB::table('pages')->where('id', $page->id)->update(['blocks' => json_encode($blocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'updated_at' => now()]);
        PageCache::clear();
    }

    public function down(): void
    {
        //
    }
};
