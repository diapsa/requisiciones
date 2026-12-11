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
            $table->unsignedInteger('departure_km')->nullable()->after('assigned_by');
            $table->string('departure_fuel_level', 20)->nullable()->after('departure_km');
            $table->unsignedInteger('arrival_km')->nullable()->after('departure_fuel_level');
            $table->timestamp('arrived_at')->nullable()->after('inspected_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicle_inspections', function (Blueprint $table) {
            $table->dropColumn(['departure_km', 'departure_fuel_level', 'arrival_km', 'arrived_at']);
        });
    }
};
