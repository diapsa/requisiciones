<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\MaintenanceType;
use App\Enums\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleMaintenance;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VehicleMaintenanceControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::factory()->create(['name' => 'Ana Ruiz'])->assignRole(Role::Admin);
        $this->vehicle = Vehicle::factory()->create(['model' => 'Nissan NP300']);
    }

    public function test_the_history_shows_25_maintenances_per_page_and_its_links_go_back_to_it(): void
    {
        VehicleMaintenance::factory()->count(26)->for($this->vehicle)->create();

        $nextPage = $this->actingAs($this->admin)
            ->get(route('vehicles.maintenances.index', $this->vehicle))
            ->assertInertia(fn (Assert $page) => $page
                ->has('maintenances.data', 25)
                ->where('maintenances.total', 26)
            )
            ->inertiaProps('maintenances.next_page_url');

        $this->assertIsString($nextPage);
        $this->assertStringEndsWith('#maintenances', $nextPage);
    }

    public function test_the_administrator_registers_a_maintenance_with_its_receipt_and_sees_the_history(): void
    {
        Storage::fake('local');

        $this->actingAs($this->admin)
            ->post(route('vehicles.maintenances.store', $this->vehicle), $this->validPayload([
                'receipt' => UploadedFile::fake()->create('factura.pdf', 200, 'application/pdf'),
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('vehicles.maintenances.index', $this->vehicle))
            ->assertInertiaFlash('toast.message', 'Mantenimiento registrado.');

        $maintenance = $this->vehicle->maintenances()->sole();
        $this->assertSame(MaintenanceType::Preventive, $maintenance->type);
        $this->assertSame('3500.50', $maintenance->cost);
        $this->assertTrue($maintenance->registeredBy?->is($this->admin));
        Storage::disk('local')->assertExists((string) $maintenance->receipt_path);

        $this->get(route('vehicles.maintenances.index', $this->vehicle))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('vehicles/maintenances')
                ->where('vehicle.current_km', 45000)
                ->where('maintenances.data.0.description', 'Cambio de aceite y filtros')
                ->where('maintenances.data.0.has_receipt', true)
                ->where('maintenances.data.0.registered_by', 'Ana Ruiz'));

        $this->get(route('vehicles.maintenances.receipt', [$this->vehicle, $maintenance]))
            ->assertOk()
            ->assertHeader('content-disposition', "inline; filename=mantenimiento-{$maintenance->id}.pdf");

        $this->head(route('vehicles.maintenances.receipt', [$this->vehicle, $maintenance]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_correcting_a_maintenance_replaces_its_receipt_and_deleting_it_removes_the_file(): void
    {
        Storage::fake('local');
        $savedReceipt = (string) UploadedFile::fake()->image('vieja.jpg')->store("vehicle-maintenances/{$this->vehicle->id}", 'local');
        $maintenance = VehicleMaintenance::factory()->for($this->vehicle)->create(['receipt_path' => $savedReceipt]);

        $this->actingAs($this->admin)
            ->put(route('vehicles.maintenances.update', [$this->vehicle, $maintenance]), $this->validPayload([
                'type' => 'corrective',
                'receipt' => UploadedFile::fake()->image('nueva.jpg'),
            ]))
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Mantenimiento actualizado.');

        $maintenance->refresh();
        $this->assertSame(MaintenanceType::Corrective, $maintenance->type);
        $this->assertNotSame($savedReceipt, $maintenance->receipt_path);
        $this->assertSame([$maintenance->receipt_path], Storage::disk('local')->allFiles());

        $this->actingAs($this->admin)
            ->delete(route('vehicles.maintenances.destroy', [$this->vehicle, $maintenance]))
            ->assertRedirect(route('vehicles.maintenances.index', $this->vehicle));

        $this->assertModelMissing($maintenance);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidMaintenances')]
    public function test_rejects_an_invalid_maintenance(array $overrides, string $field, string $message): void
    {
        $this->actingAs($this->admin)
            ->post(route('vehicles.maintenances.store', $this->vehicle), $this->validPayload($overrides))
            ->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseCount('vehicle_maintenances', 0);
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidMaintenances(): array
    {
        return [
            'unknown type' => [['type' => 'cosmetic'], 'type', 'Elige si fue preventivo o correctivo.'],
            'in the future' => [['performed_on' => '2099-01-01'], 'performed_on', 'La fecha no puede ser posterior a hoy.'],
            'without mileage' => [['odometer_km' => ''], 'odometer_km', 'Escribe el kilometraje del vehículo.'],
            'without description' => [['description' => ''], 'description', 'Describe qué se le hizo.'],
            'cost with three decimals' => [['cost' => '10.555'], 'cost', 'Escribe el costo en pesos, con hasta dos decimales.'],
        ];
    }

    #[DataProvider('rolesLookingAfterTheVehicles')]
    public function test_managers_and_coordinators_also_register_maintenances(Role $role): void
    {
        $user = User::factory()->create()->assignRole($role);

        $this->actingAs($user)
            ->post(route('vehicles.maintenances.store', $this->vehicle), $this->validPayload())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('vehicles.maintenances.index', $this->vehicle));

        $this->assertTrue($this->vehicle->maintenances()->sole()->registeredBy?->is($user));
    }

    /**
     * @return array<string, array{Role}>
     */
    public static function rolesLookingAfterTheVehicles(): array
    {
        return [
            'manager' => [Role::Manager],
            'coordinator' => [Role::Coordinator],
        ];
    }

    public function test_a_requester_does_not_see_or_change_the_maintenances(): void
    {
        $requester = User::factory()->create()->assignRole(Role::Requester);
        $maintenance = VehicleMaintenance::factory()->for($this->vehicle)->create();

        $this->actingAs($requester)->get(route('vehicles.maintenances.index', $this->vehicle))->assertForbidden();
        $this->actingAs($requester)->post(route('vehicles.maintenances.store', $this->vehicle), $this->validPayload())->assertForbidden();
        $this->actingAs($requester)->delete(route('vehicles.maintenances.destroy', [$this->vehicle, $maintenance]))->assertForbidden();

        $this->actingAs($this->admin)
            ->delete(route('vehicles.maintenances.destroy', [Vehicle::factory()->create(), $maintenance]))
            ->assertNotFound();

        $this->assertModelExists($maintenance);
    }

    /**
     * A preventive service at 45,000 km, with the given changes merged in.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'type' => 'preventive',
            'performed_on' => today()->toDateString(),
            'odometer_km' => 45000,
            'description' => 'Cambio de aceite y filtros',
            'workshop' => 'Servicio Nissan Saltillo',
            'cost' => '3500.50',
            ...$overrides,
        ];
    }
}
