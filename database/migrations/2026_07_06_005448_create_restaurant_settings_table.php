<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurant_settings', function (Blueprint $table) {
            $table->id();

            $table->string('restaurant_name', 100);
            $table->string('tagline', 150)->nullable();

            $table->string('phone', 20)->nullable();
            $table->string('whatsapp_number', 20)->nullable();

            $table->text('address')->nullable();
            $table->text('google_maps_embed_url')->nullable();

            $table->decimal('default_dp_amount', 12, 2)->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_settings');
    }
};
