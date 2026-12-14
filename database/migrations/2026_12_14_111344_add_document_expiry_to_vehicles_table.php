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
        Schema::table('vehicles', function (Blueprint $table) {
            $table->date('insurance_expires_on')->nullable()->after('km_per_liter');
            $table->date('verification_expires_on')->nullable()->after('insurance_expires_on');
            $table->string('insurance_last_notice', 30)->nullable()->after('verification_expires_on');
            $table->string('verification_last_notice', 30)->nullable()->after('insurance_last_notice');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['insurance_expires_on', 'verification_expires_on', 'insurance_last_notice', 'verification_last_notice']);
        });
    }
};
