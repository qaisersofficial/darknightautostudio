<?php

use App\Support\PageCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The email service may be outside the United States. The seeder only fills
 * empty tables, so the live page is updated here, and only where its text has
 * not been edited.
 */
return new class extends Migration
{
    private const string OLD = 'Our website and its database are hosted by service providers in the United States, so your information may be stored and processed there.';

    private const string NEW = 'Our website, its database and our email are run by service providers outside Canada, in places such as the United States and the European Union, so your information may be stored and processed there.';

    public function up(): void
    {
        $this->replace(self::OLD, self::NEW, 'December 15, 2026', 'December 20, 2026');
    }

    public function down(): void
    {
        $this->replace(self::NEW, self::OLD, 'December 20, 2026', 'December 15, 2026');
    }

    private function replace(string $from, string $to, string $oldDate, string $newDate): void
    {
        $page = DB::table('pages')->where('slug', 'privacy-policy')->first();

        if ($page === null || ! str_contains((string) $page->body, $from)) {
            return;
        }

        DB::table('pages')->where('id', $page->id)->update([
            'body' => str_replace($from, $to, $page->body),
            'lead' => str_replace("Last updated {$oldDate}.", "Last updated {$newDate}.", (string) $page->lead),
            'updated_at' => now(),
        ]);

        PageCache::clear();
    }
};
