<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether the requisition's expenses are backed by invoices. The others (NC) come from another account of the company
 * and take neither vehicle nor equipment (docs/reglas-de-negocio.md#requisiciones-nc). Every existing one is deductible.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('requisitions', function (Blueprint $table) {
            $table->boolean('is_deductible')->default(true)->after('vehicle_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('requisitions', function (Blueprint $table) {
            $table->dropColumn('is_deductible');
        });
    }
};
