<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\InspectionResult;
use App\Enums\RequisitionStatus;
use App\Enums\Role;
use App\Enums\VehicleCheckPoint;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleInspection;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VehicleInspectionControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $requester;

    private User $coordinator;

    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->requester = User::factory()->create()->assignRole(Role::Requester);
        $this->coordinator = User::factory()->create(['name' => 'Laura Méndez'])->assignRole(Role::Coordinator);
        $this->vehicle = Vehicle::factory()->create(['model' => 'Nissan NP300', 'plate_number' => 'ABC-123']);
    }

    public function test_the_requester_records_the_inspection_with_a_photo_of_what_needs_attention(): void
    {
        Storage::fake('local');
        $this->freezeSecond();
        $requisition = $this->tripByCar();

        $this->actingAs($this->requester)
            ->post(route('requisitions.vehicle-inspections.store', $requisition), $this->validPayload([
                'vehicle_id' => $this->vehicle->id,
                'notes' => ' Kilometraje 45,200 ',
                'items' => [
                    'tires' => [
                        'result' => 'needs_attention',
                        'comment' => ' Llanta trasera izquierda baja ',
                        'photo' => UploadedFile::fake()->image('llanta.jpg'),
                    ],
                    'air_conditioning' => ['result' => 'not_applicable'],
                ],
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('requisitions.show', $requisition))
            ->assertInertiaFlash('toast.message', 'Se guardó la revisión. Un punto requiere atención.');

        $inspection = $requisition->vehicleInspections()->sole();
        $this->assertTrue($inspection->vehicle->is($this->vehicle));
        $this->assertTrue($inspection->inspector->is($this->requester));
        $this->assertSame('Kilometraje 45,200', $inspection->notes);
        $this->assertTrue($inspection->inspected_at->equalTo(now()));
        $this->assertSame(count(VehicleCheckPoint::cases()), $inspection->items()->count());

        $tires = $inspection->items()->where('check_point', VehicleCheckPoint::Tires)->sole();
        $this->assertSame(InspectionResult::NeedsAttention, $tires->result);
        $this->assertSame('Llanta trasera izquierda baja', $tires->comment);
        $this->assertNotNull($tires->photo_path);
        Storage::disk('local')->assertExists($tires->photo_path);

        $this->assertSame(InspectionResult::NotApplicable, $inspection->items()->where('check_point', VehicleCheckPoint::AirConditioning)->sole()->result);
        $this->assertSame(15, $inspection->items()->where('result', InspectionResult::Ok)->count());
    }

    public function test_checking_the_vehicle_again_replaces_the_results_and_the_photos(): void
    {
        Storage::fake('local');
        $requisition = $this->tripByCar(['status' => RequisitionStatus::Approved]);
        $inspection = VehicleInspection::factory()->for($requisition)->for($this->vehicle)->withAllPoints()->create();
        $oldTiresPhoto = UploadedFile::fake()->image('antes.jpg')->store("vehicle-inspections/{$requisition->id}", 'local');
        $oldBrakesPhoto = UploadedFile::fake()->image('frenos.jpg')->store("vehicle-inspections/{$requisition->id}", 'local');
        $keptLightsPhoto = UploadedFile::fake()->image('luces.jpg')->store("vehicle-inspections/{$requisition->id}", 'local');
        $inspection->items()->where('check_point', VehicleCheckPoint::Tires)->update(['photo_path' => $oldTiresPhoto]);
        $inspection->items()->where('check_point', VehicleCheckPoint::Brakes)->update(['photo_path' => $oldBrakesPhoto]);
        $inspection->items()->where('check_point', VehicleCheckPoint::Lights)->update(['photo_path' => $keptLightsPhoto]);

        $this->actingAs($this->requester)
            ->put(route('requisitions.vehicle-inspections.update', [$requisition, $inspection]), $this->validPayload([
                'items' => [
                    'tires' => ['result' => 'ok', 'photo' => UploadedFile::fake()->image('despues.jpg')],
                    'brakes' => ['result' => 'ok', 'remove_photo' => '1'],
                ],
            ]))
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Se guardó la revisión del vehículo.');

        $this->assertSame(1, $requisition->vehicleInspections()->count());
        $this->assertSame(count(VehicleCheckPoint::cases()), $inspection->items()->count());

        $tiresPhoto = $inspection->items()->where('check_point', VehicleCheckPoint::Tires)->sole()->photo_path;
        $this->assertNotNull($tiresPhoto);
        $this->assertNotSame($oldTiresPhoto, $tiresPhoto);
        $this->assertNull($inspection->items()->where('check_point', VehicleCheckPoint::Brakes)->sole()->photo_path);
        $this->assertSame($keptLightsPhoto, $inspection->items()->where('check_point', VehicleCheckPoint::Lights)->sole()->photo_path);

        Storage::disk('local')->assertExists([$tiresPhoto, $keptLightsPhoto]);
        Storage::disk('local')->assertMissing([$oldTiresPhoto, $oldBrakesPhoto]);
    }

    public function test_every_point_needs_a_result_and_what_needs_attention_needs_a_comment(): void
    {
        $requisition = $this->tripByCar();
        $payload = $this->validPayload([
            'vehicle_id' => $this->vehicle->id,
            'items' => ['coolant' => ['result' => 'needs_attention', 'comment' => '  ']],
        ]);
        unset($payload['items']['brakes']);

        $this->actingAs($this->requester)
            ->post(route('requisitions.vehicle-inspections.store', $requisition), $payload)
            ->assertSessionHasErrors([
                'items.brakes.result' => 'Marca cómo encontraste este punto.',
                'items.coolant.comment' => 'Explica qué requiere atención.',
            ]);

        $this->assertDatabaseCount('vehicle_inspections', 0);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidInspections')]
    public function test_rejects_invalid_inspection_data(array $overrides, string $field, string $message): void
    {
        Storage::fake('local');
        $requisition = $this->tripByCar();

        $this->actingAs($this->requester)
            ->post(route('requisitions.vehicle-inspections.store', $requisition), $this->validPayload([
                'vehicle_id' => $this->vehicle->id,
                ...$overrides,
            ]))
            ->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseCount('vehicle_inspections', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidInspections(): array
    {
        return [
            'unknown result' => [['items' => ['tires' => ['result' => 'regular']]], 'items.tires.result', 'Elige Bien, Requiere atención o No aplica.'],
            'photo that is not an image' => [['items' => ['tires' => ['result' => 'ok', 'photo' => UploadedFile::fake()->create('llanta.pdf', 50, 'application/pdf')]]], 'items.tires.photo', 'La foto debe ser JPG, PNG o WEBP.'],
            'photo over 10 MB' => [['items' => ['tires' => ['result' => 'ok', 'photo' => UploadedFile::fake()->image('llanta.jpg')->size(10241)]]], 'items.tires.photo', 'La foto no puede pesar más de 10 MB.'],
            'missing vehicle' => [['vehicle_id' => null], 'vehicle_id', 'Elige el vehículo que revisaste.'],
        ];
    }

    public function test_only_a_vehicle_of_the_trip_is_inspected_and_only_once(): void
    {
        $requisition = $this->tripByCar();
        $otherVehicle = Vehicle::factory()->create();

        $this->actingAs($this->requester)
            ->post(route('requisitions.vehicle-inspections.store', $requisition), $this->validPayload(['vehicle_id' => $otherVehicle->id]))
            ->assertSessionHasErrors(['vehicle_id' => 'Ese vehículo no está en las partidas de la requisición.']);

        VehicleInspection::factory()->for($requisition)->for($this->vehicle)->withAllPoints()->create();

        $this->actingAs($this->requester)
            ->post(route('requisitions.vehicle-inspections.store', $requisition), $this->validPayload(['vehicle_id' => $this->vehicle->id]))
            ->assertSessionHasErrors(['vehicle_id' => 'Ese vehículo ya tiene revisión; edítala en lugar de crear otra.']);

        $this->assertDatabaseCount('vehicle_inspections', 1);
    }

    public function test_a_coordinator_cannot_fill_in_the_requesters_inspection(): void
    {
        $requisition = $this->tripByCar(['status' => RequisitionStatus::Submitted]);

        $this->actingAs($this->coordinator)
            ->post(route('requisitions.vehicle-inspections.store', $requisition), $this->validPayload(['vehicle_id' => $this->vehicle->id]))
            ->assertForbidden();

        $this->assertDatabaseCount('vehicle_inspections', 0);
    }

    #[DataProvider('statusesWithoutInspection')]
    public function test_not_even_an_administrator_changes_the_inspection_of_a_finished_requisition(RequisitionStatus $status): void
    {
        $requisition = $this->tripByCar(['status' => $status]);
        $inspection = VehicleInspection::factory()->for($requisition)->for($this->vehicle)->withAllPoints()->create();
        $administrator = User::factory()->create()->assignRole(Role::Admin);

        $this->actingAs($administrator)
            ->put(route('requisitions.vehicle-inspections.update', [$requisition, $inspection]), $this->validPayload([
                'items' => ['tires' => ['result' => 'needs_attention', 'comment' => 'Cambio tardío']],
            ]))
            ->assertSessionHasErrors(['requisition' => 'La revisión del vehículo ya no se puede cambiar en esta requisición.']);

        $this->assertSame(0, $inspection->items()->where('result', InspectionResult::NeedsAttention)->count());
    }

    /**
     * @return array<string, array{RequisitionStatus}>
     */
    public static function statusesWithoutInspection(): array
    {
        return [
            'rejected' => [RequisitionStatus::Rejected],
            'cancelled' => [RequisitionStatus::Cancelled],
        ];
    }

    public function test_the_inspection_of_another_requisition_is_not_found(): void
    {
        $requisition = $this->tripByCar();
        $otherInspection = VehicleInspection::factory()
            ->for($this->tripByCar())
            ->for($this->vehicle)
            ->withAllPoints()
            ->create();

        $this->actingAs($this->requester)
            ->put(route('requisitions.vehicle-inspections.update', [$requisition, $otherInspection]), $this->validPayload())
            ->assertNotFound();
    }

    public function test_a_point_that_needs_attention_does_not_stop_the_requisition_from_being_sent(): void
    {
        $requisition = $this->tripByCar();
        VehicleInspection::factory()->for($requisition)->for($this->vehicle)->withAllPoints(InspectionResult::NeedsAttention)->create();

        $this->actingAs($this->requester)
            ->post(route('requisitions.submission.store', $requisition), ['terms' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertSame(RequisitionStatus::Submitted, $requisition->refresh()->status);
    }

    public function test_whoever_authorizes_sees_what_needs_attention_and_cannot_change_it(): void
    {
        $requisition = $this->tripByCar(['status' => RequisitionStatus::Submitted]);
        $inspection = VehicleInspection::factory()->for($requisition)->for($this->vehicle)->withAllPoints()->create();
        $inspection->items()->where('check_point', VehicleCheckPoint::Brakes)->update([
            'result' => InspectionResult::NeedsAttention,
            'comment' => 'Rechinan al frenar',
        ]);

        $this->actingAs($this->coordinator)
            ->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->where('can.inspectVehicles', false)
                ->has('vehicleInspections', 1)
                ->where('vehicleInspections.0.vehicle.model', 'Nissan NP300')
                ->where('vehicleInspections.0.inspection.attention_count', 1)
                ->where('vehicleInspections.0.inspection.items.0.check_point', 'brakes')
                ->where('vehicleInspections.0.inspection.items.0.result', 'needs_attention')
                ->where('vehicleInspections.0.inspection.items.0.comment', 'Rechinan al frenar')
                ->has('inspectionOptions.checkPoints', count(VehicleCheckPoint::cases()))
            );

        $this->actingAs($this->requester)
            ->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page->where('can.inspectVehicles', true));
    }

    public function test_a_vehicle_of_the_trip_is_listed_as_pending_until_it_is_inspected(): void
    {
        $requisition = $this->tripByCar();

        $this->actingAs($this->requester)
            ->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->has('vehicleInspections', 1)
                ->where('vehicleInspections.0.vehicle.id', $this->vehicle->id)
                ->where('vehicleInspections.0.inspection', null)
            );
    }

    public function test_whoever_can_see_the_requisition_opens_a_photo(): void
    {
        Storage::fake('local');
        $requisition = $this->tripByCar();
        $inspection = VehicleInspection::factory()->for($requisition)->for($this->vehicle)->withAllPoints()->create();
        $item = $inspection->items()->where('check_point', VehicleCheckPoint::Tires)->sole();
        $item->update(['photo_path' => UploadedFile::fake()->image('llanta.jpg')->store("vehicle-inspections/{$requisition->id}", 'local')]);
        $route = route('requisitions.vehicle-inspections.items.photo', [$requisition, $inspection, $item]);

        foreach ([$this->requester, $this->coordinator] as $viewer) {
            $this->actingAs($viewer)
                ->get($route)
                ->assertOk()
                ->assertHeader('content-disposition', "inline; filename=revision-{$requisition->number}-tires.jpg");
        }

        $this->actingAs(User::factory()->create()->assignRole(Role::Requester))
            ->get($route)
            ->assertForbidden();
    }

    /**
     * A draft of the requester with a car trip that uses the test vehicle.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function tripByCar(array $attributes = []): Requisition
    {
        $requisition = Requisition::factory()->for($this->requester, 'requester')->create($attributes);
        RequisitionItem::factory()->for($requisition)->create(['vehicle_id' => $this->vehicle->id]);

        return $requisition;
    }

    /**
     * Every point found in good condition, with the given changes merged in.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        $items = [];

        foreach (VehicleCheckPoint::cases() as $point) {
            $items[$point->value] = ['result' => 'ok'];
        }

        /** @var array<string, array<string, mixed>> $itemOverrides */
        $itemOverrides = $overrides['items'] ?? [];
        unset($overrides['items']);

        return [...$overrides, 'items' => array_replace($items, $itemOverrides)];
    }
}
