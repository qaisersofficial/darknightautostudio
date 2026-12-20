<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instagram_posts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('shortcode')->unique();
            $table->string('description', 500);
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('status')->default('pending');
            $table->string('source')->default('page');
            $table->string('token_hash')->unique();
            $table->text('token');
            $table->timestamp('consented_at');
            $table->timestamp('confirmation_sent_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->text('email_error')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('accessibility_feedback', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('contact')->nullable();
            $table->text('message');
            $table->boolean('is_handled')->default(false);
            $table->text('action_taken')->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->timestamp('studio_emailed_at')->nullable();
            $table->text('email_error')->nullable();
            $table->timestamps();

            $table->index('is_handled');
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->boolean('offer_panel_enabled')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('offer_panel_enabled');
        });
        Schema::dropIfExists('accessibility_feedback');
        Schema::dropIfExists('subscribers');
        Schema::dropIfExists('instagram_posts');
    }
};
