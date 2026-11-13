<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->timestamp('cancellation_wa_confirmed_at')
                ->nullable()
                ->after('cancellation_reason');
        });

        Schema::create('payment_refunds', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('reservation_id')
                ->constrained('reservations')
                ->cascadeOnDelete();

            $table->foreignId('payment_id')
                ->unique()
                ->constrained('payments')
                ->cascadeOnDelete();

            $table->foreignId('requested_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('confirmed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->enum('channel', [
                'midtrans',
                'manual',
            ]);

            $table->enum('status', [
                'pending',
                'processing',
                'completed',
            ])->default('pending');

            $table->string('refund_key', 100)->unique();
            $table->string('external_refund_id', 100)->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('reason', 255);
            $table->unsignedSmallInteger('attempt_count')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('requested_at');
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamps();

            $table->index([
                'channel',
                'status',
            ]);
            $table->index([
                'reservation_id',
                'status',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_refunds');

        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropColumn('cancellation_wa_confirmed_at');
        });
    }
};
