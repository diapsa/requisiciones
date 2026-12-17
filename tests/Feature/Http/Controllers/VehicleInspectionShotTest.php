<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\InspectionMoment;
use App\Enums\Role;
use App\Enums\VehicleCheckPoint;
use App\Enums\VehicleShot;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleInspection;
use App\Models\VehicleInspectionShot;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VehicleInspectionShotTest extends TestCase
{
    use RefreshDatabase;

    private User $requester;

    private User $inspector;

    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(RolePermissionSeeder::class);
        $this->requester = User::factory()->create()->assignRole(Role::Requester);
        $this->inspector = User::factory()->create()->assignRole(Role::Requester);
        $this->vehicle = Vehicle::factory()->create();
    }

    public function test_the_first_inspection_asks_for_every_shot(): void
    {
        $requisition = $this->tripByCar();
        $inspection = $this->inspection($requisition);

        $this->actingAs($this->inspector)
            ->put(route('requisitions.vehicle-inspections.update', [$requisition, $inspection]), $this->departurePayload())
            ->assertSessionHasErrors([
                'shots.front' => 'Falta la foto delantera.',
                'shots.rear' => 'Falta la foto posterior.',
                'shots.right_side' => 'Falta la foto del lateral derecho.',
                'shots.left_side' => 'Falta la foto del lateral izquierdo.',
                'shots.instrument_panel' => 'Falta la foto del panel con el vehículo encendido.',
                'shots.dashboard' => 'Falta la foto del tablero.',
                'shots.trunk' => 'Falta la foto de la cajuela.',
                'shots.engine' => 'Falta la foto del motor.',
            ]);

        $this->assertTrue($inspection->fresh()?->isPending());
        $this->assertDatabaseCount('vehicle_inspection_shots', 0);
    }

    public function test_the_shots_are_kept_on_the_private_disk(): void
    {
        $requisition = $this->tripByCar();
        $inspection = $this->inspection($requisition);

        $this->actingAs($this->inspector)
            ->put(route('requisitions.vehicle-inspections.update', [$requisition, $inspection]), $this->departurePayload([
                'shots' => $this->vehicleShots(),
                'damage_photos' => [UploadedFile::fake()->image('raspon.jpg')],
            ]))
            ->assertSessionHasNoErrors();

        $shots = $inspection->shots()->orderBy('id')->get();
        $this->assertSame(
            [...array_column(VehicleShot::required(), 'value'), 'damage'],
            $shots->map(fn (VehicleInspectionShot $shot): string => $shot->shot->value)->all(),
        );

        foreach ($shots as $shot) {
            $this->assertSame(InspectionMoment::Departure, $shot->moment);
            $this->assertStringStartsWith("vehicle-inspections/{$requisition->id}/", $shot->path);
            Storage::disk('local')->assertExists($shot->path);
        }
    }

    public function test_checking_the_vehicle_again_keeps_the_shots_and_replaces_only_the_new_one(): void
    {
        $requisition = $this->tripByCar();
        $inspection = $this->inspection($requisition);
        $route = route('requisitions.vehicle-inspections.update', [$requisition, $inspection]);
        $this->actingAs($this->inspector)->put($route, $this->departurePayload(['shots' => $this->vehicleShots()]))->assertSessionHasNoErrors();
        $oldFront = $this->shotPath($inspection, VehicleShot::Front);
        $rear = $this->shotPath($inspection, VehicleShot::Rear);

        $this->actingAs($this->inspector)
            ->put($route, $this->departurePayload(['shots' => ['front' => UploadedFile::fake()->image('otra.jpg')]]))
            ->assertSessionHasNoErrors();

        $newFront = $this->shotPath($inspection, VehicleShot::Front);
        $this->assertNotSame($oldFront, $newFront);
        Storage::disk('local')->assertMissing($oldFront);
        Storage::disk('local')->assertExists($newFront);
        $this->assertSame($rear, $this->shotPath($inspection, VehicleShot::Rear));
        Storage::disk('local')->assertExists($rear);
        $this->assertSame(8, $inspection->shots()->count());
    }

    public function test_an_inspection_filled_before_the_shots_is_corrected_without_them(): void
    {
        $requisition = $this->tripByCar();
        $inspection = $this->inspection($requisition, filled: true);

        $this->actingAs($this->inspector)
            ->put(route('requisitions.vehicle-inspections.update', [$requisition, $inspection]), $this->departurePayload(['departure_km' => 45300]))
            ->assertSessionHasNoErrors();

        $this->assertSame(45300, $inspection->fresh()?->departure_km);
        $this->assertSame(0, $inspection->shots()->count());
    }

    public function test_damage_photos_are_optional_and_up_to_six(): void
    {
        $requisition = $this->tripByCar();
        $inspection = $this->inspection($requisition, filled: true);
        $saved = collect(range(1, 5))->map(fn (int $number): VehicleInspectionShot => $this->damagePhoto($inspection, InspectionMoment::Departure));
        $route = route('requisitions.vehicle-inspections.update', [$requisition, $inspection]);

        $this->actingAs($this->inspector)
            ->put($route, $this->departurePayload(['damage_photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]]))
            ->assertSessionHasErrors(['damage_photos' => 'Se pueden subir hasta 6 fotos de daños.']);

        $this->assertSame(5, $inspection->shots()->count());
        $this->assertCount(5, Storage::disk('local')->allFiles());

        $this->actingAs($this->inspector)
            ->put($route, $this->departurePayload([
                'damage_photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
                'remove_damage_photos' => [$saved->first()?->id],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(6, $inspection->shots()->where('shot', VehicleShot::Damage)->count());
        Storage::disk('local')->assertMissing((string) $saved->first()?->path);
    }

    public function test_a_damage_photo_is_removed_only_from_its_own_inspection_and_moment(): void
    {
        $requisition = $this->tripByCar();
        $inspection = $this->inspection($requisition, filled: true);
        $ownDeparture = $this->damagePhoto($inspection, InspectionMoment::Departure);
        $ownArrival = $this->damagePhoto($inspection, InspectionMoment::Arrival);
        $otherInspection = VehicleInspection::factory()->withAllPoints()->create();
        $otherDeparture = $this->damagePhoto($otherInspection, InspectionMoment::Departure);

        $this->actingAs($this->inspector)
            ->put(route('requisitions.vehicle-inspections.update', [$requisition, $inspection]), $this->departurePayload([
                'remove_damage_photos' => [$ownDeparture->id, $ownArrival->id, $otherDeparture->id],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($ownDeparture);
        Storage::disk('local')->assertMissing($ownDeparture->path);

        foreach ([$ownArrival, $otherDeparture] as $kept) {
            $this->assertModelExists($kept);
            Storage::disk('local')->assertExists($kept->path);
        }
    }

    public function test_new_shots_are_deleted_when_the_inspection_cannot_be_saved(): void
    {
        $requisition = $this->tripByCar();
        $inspection = $this->inspection($requisition, filled: true);
        $inspection->update(['destination_arrival_km' => 45300]);

        $this->actingAs($this->inspector)
            ->put(route('requisitions.vehicle-inspections.update', [$requisition, $inspection]), $this->departurePayload([
                'departure_km' => 45400,
                'shots' => ['front' => UploadedFile::fake()->image('frente.jpg')],
                'damage_photos' => [UploadedFile::fake()->image('raspon.jpg')],
            ]))
            ->assertSessionHasErrors('departure_km');

        $this->assertSame(0, $inspection->shots()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /**
     * A draft of the requester with a car trip that uses the test vehicle.
     */
    private function tripByCar(): Requisition
    {
        $requisition = Requisition::factory()->for($this->requester, 'requester')->create();
        RequisitionItem::factory()->for($requisition)->create(['vehicle_id' => $this->vehicle->id]);

        return $requisition;
    }

    /**
     * The test vehicle assigned to the test inspector, still pending or filled in before the shots existed.
     */
    private function inspection(Requisition $requisition, bool $filled = false): VehicleInspection
    {
        $factory = VehicleInspection::factory()
            ->for($requisition)
            ->for($this->vehicle)
            ->for($this->inspector, 'inspector')
            ->for($this->requester, 'assignedBy');

        return ($filled ? $factory->withAllPoints() : $factory)->create();
    }

    /**
     * A damage photo already saved, with its file on the disk.
     */
    private function damagePhoto(VehicleInspection $inspection, InspectionMoment $moment): VehicleInspectionShot
    {
        return VehicleInspectionShot::factory()->for($inspection)->create([
            'moment' => $moment,
            'shot' => VehicleShot::Damage,
            'path' => UploadedFile::fake()->image('dano.jpg')->store("vehicle-inspections/{$inspection->requisition_id}", 'local'),
        ]);
    }

    private function shotPath(VehicleInspection $inspection, VehicleShot $shot): string
    {
        return $inspection->shots()->where('moment', InspectionMoment::Departure)->where('shot', $shot)->sole()->path;
    }

    /**
     * Every point in good condition, without shots, with the given changes merged in.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function departurePayload(array $overrides = []): array
    {
        $items = [];

        foreach (VehicleCheckPoint::asked() as $point) {
            $items[$point->value] = ['result' => 'ok'];
        }

        return ['departure_km' => 45200, 'departure_fuel_level' => 'full', 'items' => $items, ...$overrides];
    }
}
