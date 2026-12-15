<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->string('whatsapp_number', 20)->nullable();
            $table->string('whatsapp_message')->nullable();
            $table->string('hours')->nullable();
            $table->string('map_url', 500)->nullable();
            $table->string('reviews_url', 500)->nullable();
            $table->string('facebook_url', 500)->nullable();
            $table->string('instagram_url', 500)->nullable();
            $table->string('tiktok_url', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_number', 'whatsapp_message', 'hours', 'map_url', 'reviews_url', 'facebook_url', 'instagram_url', 'tiktok_url']);
        });
    }
};
