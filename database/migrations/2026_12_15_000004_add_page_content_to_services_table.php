<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Everything a service page shows. ContentSeeder fills these in for services
 * that were created before the columns existed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            // "main": light layout with sub-services; "sub": the dark layout.
            $table->string('template', 10)->default('sub');
            $table->string('heading')->nullable();
            $table->string('tagline')->nullable();
            $table->string('seo_title')->nullable();
            $table->text('description')->nullable();
            $table->text('intro')->nullable();
            $table->string('duration')->nullable();
            $table->string('price')->nullable();
            $table->jsonb('included')->nullable();
            $table->jsonb('features')->nullable();
            $table->jsonb('gallery')->nullable();
            $table->jsonb('faqs')->nullable();
            $table->jsonb('whatsapp_messages')->nullable();
            $table->jsonb('blocks')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn([
                'template', 'heading', 'tagline', 'seo_title', 'description', 'intro', 'duration',
                'price', 'included', 'features', 'gallery', 'faqs', 'whatsapp_messages', 'blocks',
            ]);
        });
    }
};
