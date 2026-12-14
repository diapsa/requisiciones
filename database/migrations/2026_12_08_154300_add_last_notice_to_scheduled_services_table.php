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
        Schema::table('scheduled_services', function (Blueprint $table) {
            $table->string('last_notice', 50)->nullable()->after('baseline_km');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('scheduled_services', function (Blueprint $table) {
            $table->dropColumn('last_notice');
        });
    }
};
