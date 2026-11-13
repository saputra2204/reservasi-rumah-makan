<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservation_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('reservation_id')
                ->constrained('reservations')
                ->cascadeOnDelete();

            $table->foreignId('menu_id')
                ->constrained('menus')
                ->restrictOnDelete();

            $table->string('menu_name', 100);
            $table->decimal('unit_price', 12, 2);

            $table->unsignedInteger('quantity')->default(1);

            $table->decimal('subtotal', 12, 2);

            $table->timestamps();

            $table->unique(['reservation_id', 'menu_id'], 'reservation_menu_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_items');
    }
};
