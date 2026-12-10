<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The points of the checklist that become the first articles of every vehicle.
     */
    private const array FirstItems = [
        'spare_tire' => 'Llanta de refacción',
        'jack' => 'Gato',
        'lug_wrench' => 'Llave de cruz',
        'warning_triangles' => 'Triángulos de seguridad',
        'jumper_cables' => 'Cables pasacorriente',
        'fire_extinguisher' => 'Extintor',
        'first_aid_kit' => 'Botiquín',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('vehicle_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->string('serial_number', 60)->nullable();
            $table->string('condition', 20);
            $table->text('comments')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('vehicle_item_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_inspection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_item_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->unsignedSmallInteger('quantity');
            $table->string('departure_condition', 20);
            $table->text('departure_comment')->nullable();
            $table->string('arrival_condition', 20)->nullable();
            $table->text('arrival_comment')->nullable();
            $table->timestamps();
            $table->unique(['vehicle_inspection_id', 'vehicle_item_id']);
        });

        Schema::create('vehicle_item_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_item_id')->constrained()->cascadeOnDelete();
            $table->string('item_name', 150);
            $table->foreignId('vehicle_inspection_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->json('changes');
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        DB::table('vehicles')->orderBy('id')->pluck('id')->each($this->addFirstItems(...));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicle_item_events');
        Schema::dropIfExists('vehicle_item_checks');
        Schema::dropIfExists('vehicle_items');
    }

    /**
     * As the last checklist found them: what it did not carry is missing, and what does not apply is left out.
     */
    private function addFirstItems(int $vehicleId): void
    {
        $lastInspectionId = DB::table('vehicle_inspections')
            ->where('vehicle_id', $vehicleId)
            ->whereNotNull('inspected_at')
            ->latest('inspected_at')
            ->value('id');
        $results = DB::table('vehicle_inspection_items')
            ->where('vehicle_inspection_id', $lastInspectionId)
            ->pluck('result', 'check_point');

        foreach (self::FirstItems as $checkPoint => $name) {
            if ($results->get($checkPoint) !== 'not_applicable') {
                DB::table('vehicle_items')->insert([
                    'vehicle_id' => $vehicleId,
                    'name' => $name,
                    'condition' => $results->get($checkPoint) === 'needs_attention' ? 'missing' : 'good',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
};
