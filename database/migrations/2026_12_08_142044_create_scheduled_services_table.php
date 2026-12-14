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
        Schema::create('scheduled_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->unsignedInteger('interval_km')->nullable();
            $table->unsignedSmallInteger('interval_months')->nullable();
            $table->date('baseline_on');
            $table->unsignedInteger('baseline_km');
            $table->timestamps();

            $table->unique(['vehicle_id', 'name']);
        });

        Schema::create('maintenance_services', function (Blueprint $table) {
            $table->foreignId('vehicle_maintenance_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scheduled_service_id')->constrained()->cascadeOnDelete();

            $table->primary(['vehicle_maintenance_id', 'scheduled_service_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('maintenance_services');
        Schema::dropIfExists('scheduled_services');
    }
};
