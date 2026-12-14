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
        Schema::create('equipment_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requisition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->foreignId('handed_out_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('handed_out_at')->nullable();
            $table->string('departure_condition', 20)->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('returned_at')->nullable();
            $table->string('return_condition', 20)->nullable();
            $table->text('return_notes')->nullable();
            $table->timestamps();

            $table->unique(['requisition_id', 'equipment_id']);
        });

        Schema::create('equipment_loan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_loan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 150);
            $table->unsignedSmallInteger('quantity');
            $table->string('condition_out', 20);
            $table->string('condition_in', 20)->nullable();
            $table->text('comment')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipment_loan_items');
        Schema::dropIfExists('equipment_loans');
    }
};
