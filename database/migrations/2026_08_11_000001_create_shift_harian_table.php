<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shift_harian', function (Blueprint $table) {
            $table->id();

            $table->date('tanggal')->unique();

            $table->string('status', 20)->default('open');

            $table->foreignId('closed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('closed_at')->nullable();

            $table->unsignedInteger('jumlah_transaksi')->default(0);
            $table->unsignedInteger('jumlah_menu_terjual')->default(0);
            $table->decimal('total_pendapatan', 15, 2)->default(0);

            $table->timestamps();

            $table->index('status');
            $table->index('closed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_harian');
    }
};
