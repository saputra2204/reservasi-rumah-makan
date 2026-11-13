<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('dp_percentage')
                ->default(30)
                ->after('google_maps_embed_url');

            $table->decimal('minimum_dp_amount', 12, 2)
                ->default(25000)
                ->after('dp_percentage');

            $table->unsignedSmallInteger('payment_timeout_minutes')
                ->default(30)
                ->after('minimum_dp_amount');

            $table->unsignedSmallInteger('cancellation_cutoff_hours')
                ->default(3)
                ->after('payment_timeout_minutes');
        });

        Schema::table('reservations', function (Blueprint $table): void {
            $table->unsignedTinyInteger('dp_percentage_snapshot')
                ->default(30)
                ->after('dp_amount');

            $table->decimal('minimum_dp_amount_snapshot', 12, 2)
                ->default(25000)
                ->after('dp_percentage_snapshot');

            $table->unsignedSmallInteger('payment_timeout_minutes_snapshot')
                ->default(30)
                ->after('minimum_dp_amount_snapshot');

            $table->unsignedSmallInteger('cancellation_cutoff_hours_snapshot')
                ->default(3)
                ->after('payment_timeout_minutes_snapshot');
        });

        Schema::table('restaurant_settings', function (Blueprint $table): void {
            $table->dropColumn('default_dp_amount');
        });
    }

    public function down(): void
    {
        Schema::table('restaurant_settings', function (Blueprint $table): void {
            $table->decimal('default_dp_amount', 12, 2)
                ->default(0)
                ->after('google_maps_embed_url');
        });

        DB::table('restaurant_settings')->update([
            'default_dp_amount' => DB::raw('minimum_dp_amount'),
        ]);

        Schema::table('restaurant_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'dp_percentage',
                'minimum_dp_amount',
                'payment_timeout_minutes',
                'cancellation_cutoff_hours',
            ]);
        });

        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropColumn([
                'dp_percentage_snapshot',
                'minimum_dp_amount_snapshot',
                'payment_timeout_minutes_snapshot',
                'cancellation_cutoff_hours_snapshot',
            ]);
        });
    }
};
