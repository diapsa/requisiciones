<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\Role;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Models\ScheduledService;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleInspection;
use App\Models\VehicleMaintenance;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ScheduledServiceControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-08 10:00:00');
        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::factory()->create()->assignRole(Role::Admin);
        $this->vehicle = Vehicle::factory()->create(['model' => 'Nissan NP300']);
    }

    public function test_the_administrator_schedules_a_service_and_sees_when_it_is_due(): void
    {
        $this->actingAs($this->admin)
            ->post(route('vehicles.scheduled-services.store', $this->vehicle), $this->validPayload())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('vehicles.maintenances.index', $this->vehicle))
            ->assertInertiaFlash('toast.message', 'Servicio programado.');

        $this->get(route('vehicles.maintenances.index', $this->vehicle))
            ->assertInertia(fn (Assert $page) => $page
                ->where('vehicle.current_km', 40000)
                ->has('services', 1)
                ->where('services.0.name', 'Cambio de aceite')
                ->where('services.0.due_on', '2027-03-10')
                ->where('services.0.due_km', 50000)
                ->where('services.0.remaining_days', 92)
                ->where('services.0.remaining_km', 10000)
                ->where('services.0.status', 'on_time'));
    }

    public function test_changes_and_deletes_a_service_without_erasing_the_history(): void
    {
        $service = ScheduledService::factory()->for($this->vehicle)->create();
        $maintenance = VehicleMaintenance::factory()->for($this->vehicle)->hasAttached($service)->create();

        $this->actingAs($this->admin)
            ->put(route('vehicles.scheduled-services.update', [$this->vehicle, $service]), $this->validPayload(['interval_km' => 7500, 'interval_months' => '']))
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Servicio actualizado.');

        $service->refresh();
        $this->assertSame(7500, $service->interval_km);
        $this->assertNull($service->interval_months);

        $this->delete(route('vehicles.scheduled-services.destroy', [$this->vehicle, $service]))
            ->assertInertiaFlash('toast.message', 'Servicio eliminado.');

        $this->assertModelMissing($service);
        $this->assertModelExists($maintenance);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidServices')]
    public function test_rejects_an_invalid_service(array $overrides, string $field, string $message): void
    {
        ScheduledService::factory()->for($this->vehicle)->create(['name' => 'Frenos']);

        $this->actingAs($this->admin)
            ->post(route('vehicles.scheduled-services.store', $this->vehicle), $this->validPayload($overrides))
            ->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseCount('scheduled_services', 1);
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidServices(): array
    {
        return [
            'without name' => [['name' => ''], 'name', 'Escribe qué servicio es.'],
            'already scheduled' => [['name' => 'Frenos'], 'name', 'Este vehículo ya tiene programado ese servicio.'],
            'without interval' => [['interval_km' => '', 'interval_months' => ''], 'interval_km', 'Escribe cada cuántos kilómetros o cada cuántos meses toca.'],
            'thousands left out' => [['interval_km' => 10], 'interval_km', 'Escribe entre 1,000 y 500,000 km, sin puntos ni comas.'],
            'zero months' => [['interval_months' => 0], 'interval_months', 'Escribe entre 1 y 120 meses.'],
            'done in the future' => [['baseline_on' => '2026-12-09'], 'baseline_on', 'La fecha no puede ser posterior a hoy.'],
            'without mileage' => [['baseline_km' => ''], 'baseline_km', 'Escribe con qué kilometraje se hizo por última vez.'],
        ];
    }

    public function test_a_coordinator_schedules_services_and_a_requester_does_not(): void
    {
        $this->actingAs(User::factory()->create()->assignRole(Role::Coordinator))
            ->post(route('vehicles.scheduled-services.store', $this->vehicle), $this->validPayload())
            ->assertSessionHasNoErrors();
        $service = $this->vehicle->scheduledServices()->sole();
        $requester = User::factory()->create()->assignRole(Role::Requester);

        $this->actingAs($requester)->post(route('vehicles.scheduled-services.store', $this->vehicle), $this->validPayload())->assertForbidden();
        $this->actingAs($requester)->delete(route('vehicles.scheduled-services.destroy', [$this->vehicle, $service]))->assertForbidden();
        $this->actingAs($this->admin)
            ->delete(route('vehicles.scheduled-services.destroy', [Vehicle::factory()->create(), $service]))
            ->assertNotFound();

        $this->assertModelExists($service);
    }

    /**
     * @param  array<string, mixed>  $service
     */
    #[DataProvider('dueServices')]
    public function test_warns_by_date_or_by_mileage_whichever_comes_first(array $service, int $currentKm, string $status): void
    {
        ScheduledService::factory()->for($this->vehicle)->create(['baseline_on' => '2026-06-08', 'baseline_km' => 40000, ...$service]);
        VehicleInspection::factory()->for($this->vehicle)->withAllPoints()->create(['departure_km' => 40000, 'arrival_km' => $currentKm]);

        $this->actingAs($this->admin)
            ->get(route('vehicles.maintenances.index', $this->vehicle))
            ->assertInertia(fn (Assert $page) => $page->where('services.0.status', $status));
    }

    /**
     * Every service was last done on 2026-06-08 at 40,000 km, and today is 2026-12-08.
     *
     * @return array<string, array{array<string, mixed>, int, string}>
     */
    public static function dueServices(): array
    {
        $onlyKm = ['interval_km' => 10000, 'interval_months' => null];
        $onlyMonths = ['interval_km' => null, 'interval_months' => 6];

        return [
            '501 km left' => [$onlyKm, 49499, 'on_time'],
            '500 km left' => [$onlyKm, 49500, 'soon'],
            'at the mileage' => [$onlyKm, 50000, 'overdue'],
            '16 days left' => [[...$onlyMonths, 'baseline_on' => '2026-06-24'], 41000, 'on_time'],
            '15 days left' => [[...$onlyMonths, 'baseline_on' => '2026-06-23'], 41000, 'soon'],
            'due today' => [$onlyMonths, 41000, 'soon'],
            'due yesterday' => [[...$onlyMonths, 'baseline_on' => '2026-06-07'], 41000, 'overdue'],
            'overdue by mileage with months left' => [['interval_km' => 10000, 'interval_months' => 12], 50100, 'overdue'],
        ];
    }

    public function test_registering_a_maintenance_restarts_only_the_services_that_were_done(): void
    {
        $oil = ScheduledService::factory()->for($this->vehicle)->create(['name' => 'Cambio de aceite', 'baseline_on' => '2026-05-01', 'baseline_km' => 40000]);
        ScheduledService::factory()->for($this->vehicle)->create(['name' => 'Frenos', 'baseline_on' => '2026-05-01', 'baseline_km' => 40000]);

        $this->actingAs($this->admin)
            ->post(route('vehicles.maintenances.store', $this->vehicle), $this->maintenancePayload(['services' => [$oil->id]]))
            ->assertSessionHasNoErrors();

        $this->get(route('vehicles.maintenances.index', $this->vehicle))
            ->assertInertia(fn (Assert $page) => $page
                ->where('maintenances.data.0.services', [['id' => $oil->id, 'name' => 'Cambio de aceite']])
                ->where('services.0.name', 'Frenos')
                ->where('services.0.status', 'overdue')
                ->where('services.1.name', 'Cambio de aceite')
                ->where('services.1.last_km', 50500)
                ->where('services.1.due_km', 60500)
                ->where('services.1.due_on', '2027-06-08')
                ->where('services.1.status', 'on_time'));

        $maintenance = $this->vehicle->maintenances()->sole();
        $this->put(route('vehicles.maintenances.update', [$this->vehicle, $maintenance]), $this->maintenancePayload())
            ->assertSessionHasNoErrors();

        $this->assertCount(0, $maintenance->scheduledServices()->get());
    }

    public function test_an_older_maintenance_does_not_move_the_service_back(): void
    {
        $service = ScheduledService::factory()->for($this->vehicle)->create(['baseline_on' => '2026-10-01', 'baseline_km' => 48000]);
        VehicleMaintenance::factory()->for($this->vehicle)->hasAttached($service)->create(['performed_on' => '2026-03-01', 'odometer_km' => 38000]);

        $this->actingAs($this->admin)
            ->get(route('vehicles.maintenances.index', $this->vehicle))
            ->assertInertia(fn (Assert $page) => $page
                ->where('services.0.last_on', '2026-10-01')
                ->where('services.0.last_km', 48000));
    }

    public function test_a_maintenance_rejects_the_services_of_another_vehicle(): void
    {
        $service = ScheduledService::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('vehicles.maintenances.store', $this->vehicle), $this->maintenancePayload(['services' => [$service->id]]))
            ->assertSessionHasErrors(['services.0' => 'Elige servicios programados de este vehículo.']);

        $this->assertDatabaseCount('vehicle_maintenances', 0);
    }

    public function test_the_vehicles_and_the_panel_warn_whoever_looks_after_them_about_active_vehicles(): void
    {
        $this->overdueService($this->vehicle);
        $this->overdueService(Vehicle::factory()->create(['model' => 'Sold', 'is_active' => false]));
        ScheduledService::factory()->for(Vehicle::factory()->create(['model' => 'On time']))->create();

        $this->actingAs($this->admin)
            ->get(route('vehicles.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('vehicles.0.model', 'Nissan NP300')
                ->where('vehicles.0.service_warnings.0.name', 'Cambio de aceite')
                ->where('vehicles.0.scheduled_services_count', 1)
                ->where('vehicles.1.service_warnings', [])
                ->where('vehicles.2.service_warnings', []));

        $this->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('dueServices', 1)
                ->where('dueServices.0.id', $this->vehicle->id)
                ->where('dueServices.0.service_warnings.0.status', 'overdue'));

        $this->actingAs(User::factory()->create()->assignRole(Role::Coordinator))
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->has('dueServices', 1));

        $this->actingAs(User::factory()->create()->assignRole(Role::Requester))
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('dueServices', []));
    }

    public function test_the_requester_sees_the_overdue_service_when_choosing_the_vehicle_of_a_trip(): void
    {
        $requester = User::factory()->create()->assignRole(Role::Requester);
        $requisition = Requisition::factory()->for($requester, 'requester')->create();
        RequisitionItem::factory()->for($requisition)->create();
        $this->overdueService($this->vehicle);

        $this->actingAs($requester)
            ->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->where('itemForm.vehicles', fn (iterable $vehicles): bool => collect($vehicles)
                    ->firstWhere('id', $this->vehicle->id)['service_warnings'][0]['status'] === 'overdue'));
    }

    private function overdueService(Vehicle $vehicle): void
    {
        ScheduledService::factory()->for($vehicle)->create(['baseline_on' => '2026-05-01']);
    }

    /**
     * An oil change every 10,000 km or 6 months, last done on 2026-09-10 at 40,000 km, with the given changes merged in.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'name' => 'Cambio de aceite',
            'interval_km' => 10000,
            'interval_months' => 6,
            'baseline_on' => '2026-09-10',
            'baseline_km' => 40000,
            ...$overrides,
        ];
    }

    /**
     * A maintenance done today at 50,500 km, with the given changes merged in.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function maintenancePayload(array $overrides = []): array
    {
        return [
            'type' => 'preventive',
            'performed_on' => '2026-12-08',
            'odometer_km' => 50500,
            'description' => 'Aceite sintético y filtro',
            ...$overrides,
        ];
    }
}
