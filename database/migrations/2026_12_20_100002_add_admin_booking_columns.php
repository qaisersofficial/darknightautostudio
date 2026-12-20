<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_requests', function (Blueprint $table) {
            // "web" came through the form; "phone" was typed in by staff.
            $table->string('source', 8)->default('web');
            // A caller may have no email address.
            $table->string('email', 254)->nullable()->change();
            // Staff told the customer another way, so stop asking about emails.
            $table->timestamp('email_handled_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('booking_requests', function (Blueprint $table) {
            // The email column stays nullable: rows without one may exist.
            $table->dropColumn(['source', 'email_handled_at']);
        });
    }
};
