<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();

            $table->string('reservation_code', 30)->unique();

            $table->string('customer_name', 100);
            $table->string('customer_phone', 20);

            $table->date('reservation_date');
            $table->time('reservation_time');

            $table->unsignedInteger('guest_count')->nullable();
            $table->text('notes')->nullable();

            $table->enum('status', ['accepted', 'cancelled', 'completed'])->default('accepted');

            $table->decimal('subtotal_amount', 12, 2)->default(0);
            $table->decimal('dp_amount', 12, 2)->default(0);

            $table->foreignId('promo_id')->nullable()->constrained('promos')->nullOnDelete();
            $table->decimal('promo_amount', 12, 2)->default(0);

            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('remaining_amount', 12, 2)->default(0);

            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancellation_reason')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
