<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservation_tables', function (Blueprint $table) {
            $table->timestamp('released_at')->nullable()->after('restaurant_table_id');
        });
    }

    public function down(): void
    {
        Schema::table('reservation_tables', function (Blueprint $table) {
            $table->dropColumn('released_at');
        });
    }
};
