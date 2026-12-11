<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('geofence_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('Gramapuri Tamansari (Simulasi)');
            $table->decimal('latitude', 10, 7)->default(-6.2526000);
            $table->decimal('longitude', 10, 7)->default(107.0498000);
            $table->unsignedInteger('radius_meters')->default(150);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        DB::table('geofence_settings')->insert([
            'name' => 'Gramapuri Tamansari (Simulasi)',
            'latitude' => -6.2526000,
            'longitude' => 107.0498000,
            'radius_meters' => 150,
            'is_active' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('geofence_settings');
    }
};
