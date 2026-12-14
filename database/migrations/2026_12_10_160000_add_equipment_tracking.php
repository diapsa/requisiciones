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
        Schema::table('equipment', function (Blueprint $table) {
            $table->timestamp('reviewed_at')->nullable()->after('is_active');
        });

        Schema::table('equipment_items', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('equipment_loans', function (Blueprint $table) {
            $table->timestamp('confirmed_at')->nullable()->after('departure_condition');
            $table->text('confirmation_notes')->nullable()->after('confirmed_at');
        });

        Schema::table('equipment_loan_items', function (Blueprint $table) {
            $table->boolean('was_received')->nullable()->after('condition_out');
        });

        Schema::create('equipment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $table->foreignId('equipment_item_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('item_name', 150)->nullable();
            $table->foreignId('equipment_loan_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->json('changes');
            $table->string('condition', 20)->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipment_events');

        Schema::table('equipment_loan_items', function (Blueprint $table) {
            $table->dropColumn('was_received');
        });

        Schema::table('equipment_loans', function (Blueprint $table) {
            $table->dropColumn(['confirmed_at', 'confirmation_notes']);
        });

        Schema::table('equipment_items', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('equipment', function (Blueprint $table) {
            $table->dropColumn('reviewed_at');
        });
    }
};
