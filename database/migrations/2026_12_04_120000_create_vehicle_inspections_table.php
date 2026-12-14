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
        Schema::create('vehicle_inspections', function (Blueprint $table) {
            $table->id();

            $table->foreignId('requisition_id')->constrained('requisitions');
            $table->foreignId('vehicle_id')->constrained('vehicles');
            $table->foreignId('inspector_id')->constrained('users');
            $table->foreignId('assigned_by')->constrained('users');

            $table->text('notes')->nullable();
            $table->timestamp('inspected_at')->nullable();
            $table->timestamps();

            $table->unique(['requisition_id', 'vehicle_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicle_inspections');
    }
};
