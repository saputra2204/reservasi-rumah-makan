<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->timestamp('expires_at')
                ->nullable()
                ->after('paid_at');

            $table->index([
                'status',
                'expires_at',
            ]);
        });

        DB::table('payments')
            ->where('payment_provider', 'midtrans')
            ->where('status', 'pending')
            ->whereNull('expires_at')
            ->update([
                'expires_at' => DB::raw(
                    '(SELECT payment_expires_at FROM reservations WHERE reservations.id = payments.reservation_id)'
                ),
            ]);
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex([
                'status',
                'expires_at',
            ]);

            $table->dropColumn('expires_at');
        });
    }
};
