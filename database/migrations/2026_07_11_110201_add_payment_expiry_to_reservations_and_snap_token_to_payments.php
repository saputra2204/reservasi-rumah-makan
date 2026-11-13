<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan:
     * - status pending_payment dan expired
     * - batas waktu pembayaran reservasi
     * - token Midtrans Snap
     */
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->timestamp('payment_expires_at')
                ->nullable()
                ->after('status');

            $table->index('payment_expires_at');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->text('snap_token')
                ->nullable()
                ->after('midtrans_transaction_id');
        });

        /*
         * Mengubah pilihan status pada database MySQL/MariaDB.
         */
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE reservations
                MODIFY COLUMN status ENUM(
                    'pending_payment',
                    'accepted',
                    'expired',
                    'cancelled',
                    'completed'
                ) NOT NULL DEFAULT 'accepted'
            ");
        }
    }

    /**
     * Mengembalikan struktur database seperti sebelumnya.
     */
    public function down(): void
    {
        /*
         * Status baru harus diubah terlebih dahulu sebelum enum diperkecil.
         */
        DB::table('reservations')
            ->whereIn('status', [
                'pending_payment',
                'expired',
            ])
            ->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'updated_at' => now(),
            ]);

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE reservations
                MODIFY COLUMN status ENUM(
                    'accepted',
                    'cancelled',
                    'completed'
                ) NOT NULL DEFAULT 'accepted'
            ");
        }

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn('snap_token');
        });

        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropIndex([
                'payment_expires_at',
            ]);

            $table->dropColumn('payment_expires_at');
        });
    }
};
