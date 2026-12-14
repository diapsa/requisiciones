<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Meals start with the $170 cap that administration confirmed.
     */
    public function up(): void
    {
        Schema::table('expense_types', function (Blueprint $table) {
            $table->decimal('cap_per_person', 12, 2)->nullable()->after('default_unit');
        });

        DB::table('expense_types')->where('code', 'meals')->update(['cap_per_person' => '170.00']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expense_types', function (Blueprint $table) {
            $table->dropColumn('cap_per_person');
        });
    }
};
