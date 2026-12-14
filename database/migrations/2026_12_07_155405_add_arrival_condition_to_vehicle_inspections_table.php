<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('vehicle_inspections', function (Blueprint $table) {
            $table->string('arrival_fuel_level', 20)->nullable()->after('arrival_km');
            $table->text('arrival_damage')->nullable()->after('arrival_fuel_level');
            $table->string('arrival_photo_path', 255)->nullable()->after('arrival_damage');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicle_inspections', function (Blueprint $table) {
            $table->dropColumn(['arrival_fuel_level', 'arrival_damage', 'arrival_photo_path']);
        });
    }
};
