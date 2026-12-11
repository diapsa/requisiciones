<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Breakfast and pantry become two expense types, each one people × days × a daily rate
 * (docs/reglas-de-negocio.md#per_person_daily-desayuno-y-despensa). Existing items keep their amounts.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('expense_types')
            ->where('calculation_method', 'breakfast_reference')
            ->update(['calculation_method' => 'per_person_daily']);

        $breakfast = DB::table('expense_types')->where('code', 'breakfast')->first();

        if ($breakfast === null) {
            return;
        }

        DB::table('expense_types')
            ->where('code', 'breakfast')
            ->where('name', 'Desayuno (despensa)')
            ->update(['name' => 'Desayuno']);

        if (DB::table('expense_types')->where('code', 'pantry')->exists()) {
            return;
        }

        DB::table('expense_types')->where('sort_order', '>', $breakfast->sort_order)->increment('sort_order');
        DB::table('expense_types')->insert([
            'code' => 'pantry',
            'name' => 'Despensa',
            'calculation_method' => 'per_person_daily',
            'default_unit' => 'DÍA',
            'is_requestable' => true,
            'sort_order' => $breakfast->sort_order + 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations. The pantry type is only removed while nothing uses it.
     */
    public function down(): void
    {
        $pantry = DB::table('expense_types')->where('code', 'pantry')->first();
        $isPantryUsed = $pantry !== null && (
            DB::table('requisition_items')->where('expense_type_id', $pantry->id)->exists()
            || DB::table('expenses')->where('expense_type_id', $pantry->id)->exists()
            || DB::table('expense_rates')->where('expense_type_id', $pantry->id)->exists()
        );

        if ($pantry !== null && ! $isPantryUsed) {
            DB::table('expense_types')->where('id', $pantry->id)->delete();
            DB::table('expense_types')->where('sort_order', '>', $pantry->sort_order)->decrement('sort_order');
        }

        DB::table('expense_types')
            ->where('code', 'breakfast')
            ->where('name', 'Desayuno')
            ->update(['name' => 'Desayuno (despensa)']);

        DB::table('expense_types')
            ->where('calculation_method', 'per_person_daily')
            ->update(['calculation_method' => 'breakfast_reference']);
    }
};
