<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();

            $table->foreignId('shop_id')
                ->constrained('shops');

            $table->string('name', 255);
            $table->text('description');
            $table->unsignedInteger('price');
            $table->unsignedInteger('duration');

            $table->string('category', 255)
                ->default('Potong rambut');

            $table->boolean('active')->default(true);
            $table->boolean('sample')->default(false);

            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};