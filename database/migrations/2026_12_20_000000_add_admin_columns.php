<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Two-factor login for staff. Both are stored encrypted.
        Schema::table('users', function (Blueprint $table) {
            $table->text('app_authentication_secret')->nullable();
            $table->text('app_authentication_recovery_codes')->nullable();
        });

        Schema::table('booking_requests', function (Blueprint $table) {
            // How long the confirmed visit is expected to take, for the calendar file.
            $table->unsignedSmallInteger('confirmed_minutes')->nullable();
            $table->timestamp('confirmation_emailed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['app_authentication_secret', 'app_authentication_recovery_codes']);
        });

        Schema::table('booking_requests', function (Blueprint $table) {
            $table->dropColumn(['confirmed_minutes', 'confirmation_emailed_at']);
        });
    }
};
