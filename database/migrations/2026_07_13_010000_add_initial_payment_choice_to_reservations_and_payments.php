<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->enum('initial_payment_type', ['dp', 'full'])
                ->default('full')
                ->after('payment_expires_at');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE payments MODIFY payment_type ENUM('dp', 'full', 'settlement', 'refund') NOT NULL"
            );
        }

        DB::table('payments')
            ->where('payment_type', 'settlement')
            ->where('payment_provider', 'midtrans')
            ->whereIn('reservation_id', function ($query): void {
                $query
                    ->select('id')
                    ->from('reservations')
                    ->where('status', 'pending_payment');
            })
            ->update([
                'payment_type' => 'full',
            ]);
    }

    public function down(): void
    {
        DB::table('payments')
            ->where('payment_type', 'full')
            ->update([
                'payment_type' => 'settlement',
            ]);

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE payments MODIFY payment_type ENUM('dp', 'settlement', 'refund') NOT NULL"
            );
        }

        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropColumn('initial_payment_type');
        });
    }
};
