<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stok_harian_bahan_baku', function (Blueprint $table) {
            $table->id();

            $table->foreignId('shift_harian_id')
                ->constrained('shift_harian')
                ->cascadeOnDelete();

            $table->foreignId('bahan_baku_id')
                ->constrained('bahan_baku')
                ->restrictOnDelete();

            $table->decimal('stok_awal', 15, 3)->default(0);
            $table->decimal('stok_masuk', 15, 3)->default(0);
            $table->decimal('biaya_masuk', 15, 2)->default(0);
            $table->decimal('stok_akhir', 15, 3)->default(0);
            $table->decimal('stok_terpakai', 15, 3)->default(0);

            $table->timestamps();

            $table->unique(
                ['shift_harian_id', 'bahan_baku_id'],
                'stok_harian_shift_bahan_unique'
            );

            $table->index('bahan_baku_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_harian_bahan_baku');
    }
};
