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
        Schema::create('vehicle_maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->foreignId('registered_by')->constrained('users')->restrictOnDelete();
            $table->string('type', 20);
            $table->date('performed_on');
            $table->unsignedInteger('odometer_km');
            $table->text('description');
            $table->string('workshop', 150)->nullable();
            $table->decimal('cost', 12, 2)->nullable();
            $table->string('receipt_path', 255)->nullable();
            $table->timestamps();

            $table->index(['vehicle_id', 'performed_on']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicle_maintenances');
    }
};
