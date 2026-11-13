<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservation_items', function (Blueprint $table) {
            $table->string('variant_type', 20)->nullable()->after('unit_price');
            $table->string('sugar_level', 20)->nullable()->after('variant_type');
        });
    }

    public function down(): void
    {
        Schema::table('reservation_items', function (Blueprint $table) {
            $table->dropColumn(['variant_type', 'sugar_level']);
        });
    }
};
