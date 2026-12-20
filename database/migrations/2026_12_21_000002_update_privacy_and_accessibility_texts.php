<?php

use App\Support\PageCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The privacy policy and accessibility statement now cover sign-ups and
 * feedback. The seeder only fills empty tables, so the live pages are updated
 * here, and only where their text has not been edited.
 */
return new class extends Migration
{
    /** @var array<string, list<array{string, string}>> page => [old text, new text] */
    private const array EDITS = [
        'privacy-policy' => [
            ['- The service you ask about, your preferred date and time, and any message you write'."\n", '- The service you ask about, your preferred date and time, and any message you write'."\n".'- Your email address, if you sign up for offers and news'."\n".'- The message, and the name and contact details if you give them, if you write to us about accessibility'."\n"],
            ['## Cookies', "## Offers and News\n\nWe email offers and news only to people who sign up and confirm by pressing the button in our first email. Every email has a link to unsubscribe. We keep your address, when you agreed and when you confirmed or unsubscribed, so we can show that you agreed. We do not share the list.\n\n## Cookies"],
            ['Our public pages set no cookies.', 'Our public pages set no cookies. Your browser may remember on this device that you have seen our offer box, so that it does not appear again.'],
        ],
        'accessibility' => [
            ['Nothing on the site moves, flashes or has a time limit.', 'Nothing flashes or has a time limit. A few small movements, such as sections sliding into view, stop when your device is set to reduce motion, and the offer box can be closed.'],
            ['Content we embed from other companies, such as Google Maps, is controlled by them. Where we use it, we also give the same information as text and a plain link.', 'Content we embed from other companies, such as Instagram videos and Google Maps, is controlled by them. It loads only when you press its button, and we also give the same information as text and a plain link.'],
        ],
    ];

    public function up(): void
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

            $lead = str_replace('Last updated December 20, 2026.', 'Last updated December 21, 2026.', (string) $page->lead);

            if ($body !== $page->body || $lead !== $page->lead) {
                DB::table('pages')->where('id', $page->id)->update(['body' => $body, 'lead' => $lead, 'updated_at' => now()]);
            }
        }

        PageCache::clear();
    }

    public function down(): void
    {
        // The older wording was less complete; there is nothing to restore.
    }
};
