<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The single photo of the damage the vehicle came back with becomes the first damage photo of its return, where
     * the return now keeps several.
     */
    public function up(): void
    {
        DB::table('vehicle_inspections')
            ->whereNotNull('arrival_photo_path')
            ->orderBy('id')
            ->each(function (object $inspection): void {
                DB::table('vehicle_inspection_shots')->insert([
                    'vehicle_inspection_id' => $inspection->id,
                    'moment' => 'arrival',
                    'shot' => 'damage',
                    'path' => $inspection->arrival_photo_path,
                    'created_at' => $inspection->arrived_at ?? now(),
                    'updated_at' => $inspection->arrived_at ?? now(),
                ]);
            });

        Schema::table('vehicle_inspections', function (Blueprint $table) {
            $table->dropColumn('arrival_photo_path');
        });
    }

    /**
     * The return keeps its first damage photo again; the others stay only in the shots table.
     */
    public function down(): void
    {
        Schema::table('vehicle_inspections', function (Blueprint $table) {
            $table->string('arrival_photo_path', 255)->nullable()->after('arrival_damage');
        });

        DB::table('vehicle_inspection_shots')
            ->where('moment', 'arrival')
            ->where('shot', 'damage')
            ->orderBy('id')
            ->each(function (object $shot): void {
                DB::table('vehicle_inspections')
                    ->where('id', $shot->vehicle_inspection_id)
                    ->whereNull('arrival_photo_path')
                    ->update(['arrival_photo_path' => $shot->path]);
            });

        DB::table('vehicle_inspection_shots')
            ->where('moment', 'arrival')
            ->where('shot', 'damage')
            ->delete();
    }
};
