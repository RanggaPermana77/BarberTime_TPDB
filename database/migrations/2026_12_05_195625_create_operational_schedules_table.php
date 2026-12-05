<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operational_schedules', function (Blueprint $table) {
            $table->id();

            $table->foreignId('shop_id')
                ->constrained('shops');

            $table->unsignedTinyInteger('weekday');
            $table->string('opens_at', 5);
            $table->string('closes_at', 5);

            $table->unsignedTinyInteger('capacity')->default(1);
            $table->boolean('is_open')->default(true);

            $table->timestamps();

            $table->unique(['shop_id', 'weekday']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operational_schedules');
    }
};