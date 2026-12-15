<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\VehicleItemStatus;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleInspection;
use App\Models\VehicleMaintenance;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VehicleControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get(route('vehicles.index'))->assertRedirect(route('login'));
    }

    public function test_forbids_a_requester(): void
    {
        $user = $this->userWithRole('requester');

        $this->actingAs($user)->get(route('vehicles.index'))->assertForbidden();
        $this->actingAs($user)->post(route('vehicles.store'), $this->validPayload())->assertForbidden();

        $this->assertDatabaseCount('vehicles', 0);
    }

    public function test_a_coordinator_sees_the_vehicles_but_does_not_change_the_catalog(): void
    {
        $coordinator = $this->userWithRole('coordinator');
        $vehicle = Vehicle::factory()->create();

        $this->actingAs($coordinator)->get(route('vehicles.index'))->assertOk();
        $this->actingAs($coordinator)->post(route('vehicles.store'), $this->validPayload())->assertForbidden();
        $this->actingAs($coordinator)->put(route('vehicles.update', $vehicle), $this->validPayload())->assertForbidden();
        $this->actingAs($coordinator)->delete(route('vehicles.destroy', $vehicle))->assertForbidden();

        $this->assertModelExists($vehicle);
        $this->assertDatabaseCount('vehicles', 1);
    }

    public function test_lists_active_vehicles_first_with_how_many_requisitions_use_each(): void
    {
        Vehicle::factory()->inactive()->create(['model' => 'Chevrolet Aveo']);
        $hilux = Vehicle::factory()->create(['model' => 'Toyota Hilux']);
        Vehicle::factory()->create(['model' => 'Nissan NP300', 'tank_capacity_liters' => 80, 'km_per_liter' => 12.5]);

        $requisition = Requisition::factory()->create();
        RequisitionItem::factory()->for($requisition)->for($hilux)->count(2)->create();
        RequisitionItem::factory()->for($hilux)->create();

        $this->actingAs($this->userWithRole('admin'))
            ->get(route('vehicles.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('vehicles/index')
                ->has('vehicles', 3)
                ->where('vehicles.0.model', 'Nissan NP300')
                ->where('vehicles.0.tank_capacity_liters', '80.00')
                ->where('vehicles.0.km_per_liter', '12.50')
                ->where('vehicles.0.requisitions_count', 0)
                ->where('vehicles.1.model', 'Toyota Hilux')
                ->where('vehicles.1.requisitions_count', 2)
                ->where('vehicles.2.model', 'Chevrolet Aveo')
                ->where('vehicles.2.is_active', false)
            );
    }

    public function test_creates_a_vehicle_with_uppercase_plates(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->post(route('vehicles.store'), $this->validPayload(['plate_number' => 'abc-123-d']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('vehicles.index'))
            ->assertInertiaFlash('toast.type', 'success');

        $this->assertDatabaseHas('vehicles', [
            'model' => 'Nissan NP300',
            'plate_number' => 'ABC-123-D',
            'tank_capacity_liters' => 80,
            'km_per_liter' => 12.5,
            'is_active' => true,
            'verification_expires_on' => null,
        ]);
        $this->assertSame('2027-06-30', Vehicle::query()->sole()->insurance_expires_on?->toDateString());
    }

    public function test_the_insurance_and_verification_expiry_can_be_changed(): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->actingAs($this->userWithRole('admin'))
            ->put(route('vehicles.update', $vehicle), $this->validPayload([
                'insurance_expires_on' => '2027-03-15',
                'verification_expires_on' => '2027-01-31',
            ]))
            ->assertSessionHasNoErrors();

        $vehicle->refresh();
        $this->assertSame('2027-03-15', $vehicle->insurance_expires_on?->toDateString());
        $this->assertSame('2027-01-31', $vehicle->verification_expires_on?->toDateString());
    }

    public function test_the_list_warns_about_insurance_and_verification_close_to_expiring(): void
    {
        $this->travelTo('2026-12-14 10:00:00');
        Vehicle::factory()->create([
            'model' => 'Nissan NP300',
            'insurance_expires_on' => '2026-12-24',
            'verification_expires_on' => '2026-12-13',
        ]);
        Vehicle::factory()->create(['model' => 'Toyota Hilux', 'insurance_expires_on' => '2027-06-30']);
        Vehicle::factory()->inactive()->create(['model' => 'Chevrolet Aveo', 'insurance_expires_on' => '2026-11-30']);

        $this->actingAs($this->userWithRole('admin'))
            ->get(route('vehicles.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('vehicles.0.model', 'Nissan NP300')
                ->where('vehicles.0.insurance_expires_on', '2026-12-24')
                ->where('vehicles.0.verification_expires_on', '2026-12-13')
                ->where('vehicles.0.document_warnings', [
                    ['document' => 'insurance', 'name' => 'Seguro', 'expires_on' => '2026-12-24', 'remaining_days' => 10, 'status' => 'soon'],
                    ['document' => 'verification', 'name' => 'Verificación', 'expires_on' => '2026-12-13', 'remaining_days' => -1, 'status' => 'overdue'],
                ])
                ->where('vehicles.1.model', 'Toyota Hilux')
                ->where('vehicles.1.verification_expires_on', null)
                ->where('vehicles.1.document_warnings', [])
                ->where('vehicles.2.model', 'Chevrolet Aveo')
                ->where('vehicles.2.document_warnings', [])
            );
    }

    public function test_a_new_vehicle_starts_with_the_articles_every_one_carries(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->post(route('vehicles.store'), $this->validPayload())
            ->assertSessionHasNoErrors();

        $this->assertSame(
            ['Llanta de refacción', 'Gato', 'Llave de cruz', 'Triángulos de seguridad', 'Cables pasacorriente', 'Extintor', 'Botiquín'],
            Vehicle::query()->sole()->items()->where('status', VehicleItemStatus::Good)->orderBy('id')->pluck('name')->all(),
        );
        $this->assertDatabaseCount('vehicle_item_events', 0);
    }

    public function test_creates_an_inactive_vehicle_when_the_active_checkbox_is_unchecked(): void
    {
        $payload = $this->validPayload();
        unset($payload['is_active']);

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('vehicles.store'), $payload)
            ->assertSessionHasNoErrors();

        $this->assertFalse(Vehicle::query()->sole()->is_active);
    }

    /**
     * @param  array<string, string>  $overrides
     */
    #[DataProvider('invalidVehicles')]
    public function test_rejects_an_invalid_vehicle(array $overrides, string $field, string $message): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->post(route('vehicles.store'), $this->validPayload($overrides))
            ->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseCount('vehicles', 0);
    }

    /**
     * @return array<string, array{array<string, string>, string, string}>
     */
    public static function invalidVehicles(): array
    {
        return [
            'missing model' => [['model' => ''], 'model', 'Escribe el modelo del vehículo.'],
            'model longer than 100 characters' => [['model' => str_repeat('a', 101)], 'model', 'El modelo no puede tener más de 100 caracteres.'],
            'plates longer than 20 characters' => [['plate_number' => str_repeat('A', 21)], 'plate_number', 'Las placas no pueden tener más de 20 caracteres.'],
            'missing tank capacity' => [['tank_capacity_liters' => ''], 'tank_capacity_liters', 'Escribe la capacidad del tanque.'],
            'tank capacity of zero' => [['tank_capacity_liters' => '0'], 'tank_capacity_liters', 'La capacidad del tanque debe ser mayor a 0.'],
            'tank capacity with 3 decimals' => [['tank_capacity_liters' => '45.125'], 'tank_capacity_liters', 'La capacidad del tanque admite hasta 2 decimales.'],
            'tank capacity over the column limit' => [['tank_capacity_liters' => '10000'], 'tank_capacity_liters', 'La capacidad del tanque no puede pasar de 9,999.99 litros.'],
            'missing efficiency' => [['km_per_liter' => ''], 'km_per_liter', 'Escribe el rendimiento.'],
            'efficiency that is not a number' => [['km_per_liter' => 'doce'], 'km_per_liter', 'El rendimiento debe ser un número.'],
            'efficiency of zero' => [['km_per_liter' => '0'], 'km_per_liter', 'El rendimiento debe ser mayor a 0.'],
            'missing insurance expiry' => [['insurance_expires_on' => ''], 'insurance_expires_on', 'Escribe cuándo vence el seguro.'],
            'insurance expiry that is not a date' => [['insurance_expires_on' => 'junio'], 'insurance_expires_on', 'La fecha en que vence el seguro no es válida.'],
            'verification expiry that is not a date' => [['verification_expires_on' => 'junio'], 'verification_expires_on', 'La fecha en que vence la verificación no es válida.'],
        ];
    }

    public function test_rejects_plates_another_vehicle_already_has(): void
    {
        Vehicle::factory()->create(['plate_number' => 'ABC-123-D']);

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('vehicles.store'), $this->validPayload(['plate_number' => 'abc-123-d']))
            ->assertSessionHasErrors(['plate_number' => 'Ya hay un vehículo con esas placas.']);

        $this->assertDatabaseCount('vehicles', 1);
    }

    public function test_allows_several_vehicles_without_plates(): void
    {
        Vehicle::factory()->create(['plate_number' => null]);

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('vehicles.store'), $this->validPayload(['plate_number' => '']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('vehicles', 2);
    }

    public function test_updates_and_deactivates_a_vehicle_keeping_its_plates(): void
    {
        $vehicle = Vehicle::factory()->create(['plate_number' => 'ABC-123-D', 'km_per_liter' => 12]);

        $this->actingAs($this->userWithRole('admin'))
            ->put(route('vehicles.update', $vehicle), $this->validPayload([
                'plate_number' => 'ABC-123-D',
                'km_per_liter' => '10.5',
                'is_active' => '0',
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('vehicles.index'))
            ->assertInertiaFlash('toast.type', 'success');

        $vehicle->refresh();
        $this->assertSame('10.50', $vehicle->km_per_liter);
        $this->assertFalse($vehicle->is_active);
    }

    public function test_deletes_a_vehicle_no_requisition_uses(): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->actingAs($this->userWithRole('admin'))
            ->delete(route('vehicles.destroy', $vehicle))
            ->assertRedirect(route('vehicles.index'))
            ->assertInertiaFlash('toast.type', 'success');

        $this->assertModelMissing($vehicle);
    }

    public function test_does_not_delete_a_vehicle_used_by_a_requisition(): void
    {
        $vehicle = Vehicle::factory()->create();
        RequisitionItem::factory()->for($vehicle)->create();

        $this->actingAs($this->userWithRole('admin'))
            ->delete(route('vehicles.destroy', $vehicle))
            ->assertRedirect(route('vehicles.index'))
            ->assertInertiaFlash('toast.type', 'error');

        $this->assertModelExists($vehicle);
    }

    public function test_a_trip_that_takes_a_vehicle_without_fuel_counts_and_keeps_it_from_being_deleted(): void
    {
        $vehicle = Vehicle::factory()->create();
        $requisition = Requisition::factory()->create(['vehicle_id' => $vehicle->id]);
        RequisitionItem::factory()->for($requisition)->create(['vehicle_id' => $vehicle->id]);

        $this->actingAs($this->userWithRole('admin'))
            ->get(route('vehicles.index'))
            ->assertInertia(fn (Assert $page) => $page->where('vehicles.0.requisitions_count', 1));

        $requisition->items()->delete();
        $this->delete(route('vehicles.destroy', $vehicle))->assertInertiaFlash('toast.type', 'error');

        $this->assertModelExists($vehicle);
    }

    public function test_does_not_delete_a_vehicle_with_an_inspection_or_a_maintenance(): void
    {
        $vehicle = Vehicle::factory()->create();
        VehicleInspection::factory()->for($vehicle)->create();
        $serviced = Vehicle::factory()->create();
        VehicleMaintenance::factory()->for($serviced)->create();

        $this->actingAs($this->userWithRole('admin'))
            ->delete(route('vehicles.destroy', $serviced))
            ->assertInertiaFlash('toast.type', 'error');
        $this->assertModelExists($serviced);

        $this->actingAs($this->userWithRole('admin'))
            ->delete(route('vehicles.destroy', $vehicle))
            ->assertRedirect(route('vehicles.index'))
            ->assertInertiaFlash('toast.type', 'error');

        $this->assertModelExists($vehicle);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'model' => 'Nissan NP300',
            'plate_number' => '',
            'tank_capacity_liters' => '80',
            'km_per_liter' => '12.5',
            'is_active' => '1',
            'insurance_expires_on' => '2027-06-30',
            'verification_expires_on' => '',
            ...$overrides,
        ];
    }

    private function userWithRole(string $role): User
    {
        $this->seed(RolePermissionSeeder::class);

        return User::factory()->create()->assignRole($role);
    }
}
