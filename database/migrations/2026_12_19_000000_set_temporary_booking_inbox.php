<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Until the studio's own mailbox exists, booking alerts go to the developer's
 * inbox. Only fills an empty value, so an address set later is kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')
            ->where(fn ($query) => $query->whereNull('booking_email')->orWhere('booking_email', ''))
            ->update(['booking_email' => 'qaisers.official@gmail.com']);
    }

    public function down(): void
    {
        DB::table('settings')
            ->where('booking_email', 'qaisers.official@gmail.com')
            ->update(['booking_email' => null]);
    }
};
