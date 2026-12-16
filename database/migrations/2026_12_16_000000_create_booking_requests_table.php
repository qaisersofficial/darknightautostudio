<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_requests', function (Blueprint $table) {
            $table->id();
            // Shown to the customer and staff, such as DK-7F3K2.
            $table->string('reference', 8)->unique();
            // The private link's token: its SHA-256 to look it up, and the token
            // encrypted with APP_KEY, so the link can be sent again.
            $table->string('token_hash', 64)->unique();
            $table->text('token');

            $table->string('name', 100);
            $table->string('email', 254);
            $table->string('phone', 30)->nullable();
            $table->string('contact_method', 10);

            // The service is copied by name too, so the request still reads
            // correctly if the service is renamed or removed.
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('service_name', 100);
            $table->date('preferred_date');
            $table->string('preferred_time', 10);

            $table->string('vehicle_year', 4)->nullable();
            $table->string('vehicle_make', 60)->nullable();
            $table->string('vehicle_model', 60)->nullable();
            $table->text('message')->nullable();
            $table->timestamp('consented_at');

            $table->string('status', 12)->default('new')->index();
            $table->timestamp('confirmed_for')->nullable();
            $table->text('staff_notes')->nullable();

            // Saved first, emailed second: a failed email leaves these empty and
            // the error in email_error, so the admin can send it again.
            $table->timestamp('customer_emailed_at')->nullable();
            $table->timestamp('studio_emailed_at')->nullable();
            $table->text('email_error')->nullable();

            // Changes or cancellations the customer asked for on the private page.
            $table->string('customer_request', 10)->nullable();
            $table->text('customer_request_message')->nullable();
            $table->timestamp('customer_requested_at')->nullable();

            $table->timestamps();

            $table->index(['email', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_requests');
    }
};
