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
            $table->unsignedInteger('destination_arrival_km')->nullable()->after('departure_fuel_level');
            $table->unsignedInteger('destination_departure_km')->nullable()->after('destination_arrival_km');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicle_inspections', function (Blueprint $table) {
            $table->dropColumn(['destination_arrival_km', 'destination_departure_km']);
        });
    }
};
