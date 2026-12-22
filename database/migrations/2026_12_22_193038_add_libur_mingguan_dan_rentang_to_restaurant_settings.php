<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_settings', function (Blueprint $table) {
            $table->date('closed_until_date')->nullable()->after('closed_date');
            $table->unsignedTinyInteger('weekly_closed_day')->nullable()->after('closed_until_date');
        });
    }

    public function down(): void
    {
        Schema::table('restaurant_settings', function (Blueprint $table) {
            $table->dropColumn(['closed_until_date', 'weekly_closed_day']);
        });
    }
};
