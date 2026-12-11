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
        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('description', 150);
            $table->string('serial_number', 60)->nullable()->unique();
            $table->string('brand', 100)->nullable();
            $table->string('model', 100)->nullable();
            $table->foreignId('business_unit_id')->constrained()->restrictOnDelete();
            $table->string('place', 20);
            $table->foreignId('case_business_unit_id')->nullable()->constrained('business_units')->restrictOnDelete();
            $table->string('condition', 20);
            $table->date('purchased_on')->nullable();
            $table->string('supplier', 150)->nullable();
            $table->string('calibration_path', 255)->nullable();
            $table->text('comments')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('equipment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('serial_number', 60)->nullable();
            $table->string('brand', 100)->nullable();
            $table->string('model', 100)->nullable();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->foreignId('business_unit_id')->constrained()->restrictOnDelete();
            $table->string('place', 20);
            $table->string('condition', 20);
            $table->text('comments')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipment_items');
        Schema::dropIfExists('equipment');
    }
};
