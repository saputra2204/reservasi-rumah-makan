<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Tambahan kolom transaksi kasir
        |--------------------------------------------------------------------------
        */
        Schema::table('reservations', function (Blueprint $table) {
            $table->enum('order_type', [
                'reservation',
                'walk_in',
            ])->default('reservation')
                ->after('reservation_code');

            $table->foreignId('created_by')
                ->nullable()
                ->after('order_type')
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('completed_at')
                ->nullable();

            $table->timestamp('stock_deducted_at')
                ->nullable();

            $table->index('order_type');
            $table->index('completed_at');
        });

        /*
        |--------------------------------------------------------------------------
        | Tambahan biaya bahan pada detail pesanan
        |--------------------------------------------------------------------------
        */
        Schema::table('reservation_items', function (Blueprint $table) {
            $table->decimal('unit_cost', 14, 2)
                ->default(0)
                ->after('unit_price');

            $table->decimal('cost_subtotal', 14, 2)
                ->default(0)
                ->after('subtotal');
        });

        /*
        |--------------------------------------------------------------------------
        | Master bahan baku
        |--------------------------------------------------------------------------
        */
        Schema::create('bahan_baku', function (Blueprint $table) {
            $table->id();

            $table->string('name', 100);
            $table->string('unit', 20);

            $table->decimal('current_stock', 14, 3)
                ->default(0);

            $table->decimal('minimum_stock', 14, 3)
                ->default(0);

            $table->decimal('average_cost', 14, 2)
                ->default(0);

            $table->boolean('is_active')
                ->default(true);

            $table->timestamps();

            $table->unique('name');
            $table->index('is_active');
        });

        /*
        |--------------------------------------------------------------------------
        | Resep atau kebutuhan bahan setiap menu
        |--------------------------------------------------------------------------
        */
        Schema::create('menu_bahan_baku', function (Blueprint $table) {
            $table->id();

            $table->foreignId('menu_id')
                ->constrained('menus')
                ->cascadeOnDelete();

            $table->foreignId('bahan_baku_id')
                ->constrained('bahan_baku')
                ->cascadeOnDelete();

            $table->decimal('quantity', 14, 3);

            $table->timestamps();

            $table->unique(
                ['menu_id', 'bahan_baku_id'],
                'menu_bahan_baku_unique'
            );
        });

        /*
        |--------------------------------------------------------------------------
        | Riwayat perubahan stok bahan baku
        |--------------------------------------------------------------------------
        */
        Schema::create('mutasi_stok_bahan_baku', function (Blueprint $table) {
            $table->id();

            $table->foreignId('bahan_baku_id')
                ->constrained('bahan_baku')
                ->cascadeOnDelete();

            $table->foreignId('reservation_id')
                ->nullable()
                ->constrained('reservations')
                ->nullOnDelete();

            $table->enum('movement_type', [
                'purchase',
                'usage',
                'adjustment',
                'return',
            ]);

            // Positif menambah stok, negatif mengurangi stok.
            $table->decimal('quantity_change', 14, 3);

            $table->decimal('stock_before', 14, 3);
            $table->decimal('stock_after', 14, 3);

            $table->decimal('unit_cost', 14, 2)
                ->default(0);

            $table->decimal('total_cost', 14, 2)
                ->default(0);

            $table->text('notes')
                ->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index('movement_type');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_stok_bahan_baku');
        Schema::dropIfExists('menu_bahan_baku');
        Schema::dropIfExists('bahan_baku');

        Schema::table('reservation_items', function (Blueprint $table) {
            $table->dropColumn([
                'unit_cost',
                'cost_subtotal',
            ]);
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->dropForeign(['created_by']);

            $table->dropIndex(['order_type']);
            $table->dropIndex(['completed_at']);

            $table->dropColumn([
                'order_type',
                'created_by',
                'completed_at',
                'stock_deducted_at',
            ]);
        });
    }
};