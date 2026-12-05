<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('shop_id')
                ->constrained('shops');

            $table->foreignId('user_id')
                ->constrained('users');

            $table->foreignId('service_id')
                ->constrained('services');

            $table->string('code', 255)->unique();
            $table->date('booking_date')->index();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');

            $table->unsignedInteger('queue_number');

            // Kolom kompatibilitas tetap dipertahankan.
            $table->string('service_name', 255);

            $table->unsignedInteger('total');
            $table->unsignedInteger('payment_amount');

            $table->string('status', 255)
                ->default('pending');

            $table->string('payment_status', 255)
                ->default('unpaid');

            $table->dateTime('expires_at');
            $table->dateTime('paid_at')->nullable();
            $table->string('snap_token', 255)->nullable();

            $table->string('email_status', 255)
                ->default('pending');

            $table->dateTime('email_sent_at')->nullable();

            $table->timestamps();

            $table->unique([
                'shop_id',
                'booking_date',
                'queue_number',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};