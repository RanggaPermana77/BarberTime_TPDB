<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedInteger('queue_number')
                ->nullable()
                ->change();
        });
    }

    public function down(): void
    {
        if (
            DB::table('bookings')
                ->whereNull('queue_number')
                ->exists()
        ) {
            throw new RuntimeException(
                'Rollback ditolak: masih ada booking tanpa nomor antrean.'
            );
        }

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedInteger('queue_number')
                ->nullable(false)
                ->change();
        });
    }
};