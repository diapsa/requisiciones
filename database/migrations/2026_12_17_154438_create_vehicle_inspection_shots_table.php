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
        Schema::create('vehicle_inspection_shots', function (Blueprint $table) {
            $table->id();

            $table->foreignId('vehicle_inspection_id')->constrained('vehicle_inspections')->cascadeOnDelete();

            $table->string('moment', 20);
            $table->string('shot', 30);
            $table->string('path', 255);
            $table->timestamps();

            $table->index(['vehicle_inspection_id', 'moment', 'shot'], 'vehicle_inspection_shots_lookup_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicle_inspection_shots');
    }
};
