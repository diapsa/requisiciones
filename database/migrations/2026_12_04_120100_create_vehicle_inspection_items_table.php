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
        Schema::create('vehicle_inspection_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('vehicle_inspection_id')->constrained('vehicle_inspections')->cascadeOnDelete();

            $table->string('check_point', 40);
            $table->string('result', 20);
            $table->text('comment')->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->timestamps();

            $table->unique(['vehicle_inspection_id', 'check_point'], 'vehicle_inspection_items_point_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicle_inspection_items');
    }
};
