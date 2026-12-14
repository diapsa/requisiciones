<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The "_B" suffix of the Excel folios is ignored: asking for more money is a new requisition,
     * so the suffix and the link to the original one are no longer kept.
     */
    public function up(): void
    {
        Schema::table('requisitions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn('suffix');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('requisitions', function (Blueprint $table) {
            $table->string('suffix', 5)->nullable()->after('sequence');
            $table->foreignId('parent_id')->nullable()->after('suffix')->constrained('requisitions');
        });
    }
};
