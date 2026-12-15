<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Every article is one piece with its own serial number, so nobody can say which of the batteries they did not take
 * (docs/reglas-de-negocio.md#equipos). An article saved with several pieces becomes one row per piece, numbered.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        /** @var array<int, list<int>> $piecesOf The rows each article became, by its id: the first one keeps it. */
        $piecesOf = [];

        DB::table('equipment_items')->where('quantity', '>', 1)->orderBy('id')->get()->each(function (object $item) use (&$piecesOf): void {
            $row = (array) $item;
            unset($row['id'], $row['quantity']);

            DB::table('equipment_items')->where('id', $item->id)->update(['name' => "{$item->name} 1"]);
            $piecesOf[$item->id] = [$item->id];

            for ($piece = 2; $piece <= $item->quantity; $piece++) {
                $piecesOf[$item->id][] = DB::table('equipment_items')->insertGetId([...$row, 'name' => "{$item->name} {$piece}", 'serial_number' => null]);
            }
        });

        // What already left is split the same way, each row pointing to its piece. Its serial number stays empty,
        // because nobody wrote it down when it left.
        DB::table('equipment_loan_items')->where('quantity', '>', 1)->orderBy('id')->get()->each(function (object $item) use ($piecesOf): void {
            $row = (array) $item;
            unset($row['id'], $row['quantity']);
            $pieces = $piecesOf[$item->equipment_item_id] ?? [$item->equipment_item_id];

            DB::table('equipment_loan_items')->where('id', $item->id)->update(['name' => "{$item->name} 1"]);

            for ($piece = 2; $piece <= $item->quantity; $piece++) {
                DB::table('equipment_loan_items')->insert([
                    ...$row,
                    'name' => "{$item->name} {$piece}",
                    'equipment_item_id' => $pieces[$piece - 1] ?? null,
                ]);
            }
        });

        Schema::table('equipment_items', function (Blueprint $table) {
            $table->dropColumn('quantity');
        });

        Schema::table('equipment_loan_items', function (Blueprint $table) {
            $table->dropColumn('quantity');
            $table->string('serial_number', 60)->nullable()->after('name');
        });
    }

    /**
     * Reverse the migrations. The pieces stay apart, each one counted once.
     */
    public function down(): void
    {
        Schema::table('equipment_loan_items', function (Blueprint $table) {
            $table->dropColumn('serial_number');
            $table->unsignedSmallInteger('quantity')->default(1)->after('name');
        });

        Schema::table('equipment_items', function (Blueprint $table) {
            $table->unsignedSmallInteger('quantity')->default(1)->after('model');
        });
    }
};
