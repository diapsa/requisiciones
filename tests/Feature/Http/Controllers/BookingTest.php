<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\RequisitionStatus;
use App\Enums\Role;
use App\Models\Equipment;
use App\Models\EquipmentLoan;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleInspection;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * A sent trip keeps its vehicles and equipment occupied on its dates (docs/reglas-de-negocio.md#vehículos-y-equipos-ocupados).
 */
class BookingTest extends TestCase
{
    use RefreshDatabase;

    private User $requester;

    private Vehicle $vehicle;

    private Equipment $equipment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-10 10:00');
        $this->seed(RolePermissionSeeder::class);
        User::factory()->create()->assignRole(Role::Coordinator);
        $this->requester = User::factory()->create()->assignRole(Role::Requester);
        $this->vehicle = Vehicle::factory()->create(['model' => 'JMC Vigus', 'plate_number' => 'ABC-123']);
        $this->equipment = Equipment::factory()->create(['name' => 'Ultrasonido']);
    }

    #[DataProvider('tripsOnTheSameDays')]
    public function test_the_first_trip_sent_keeps_the_vehicle(RequisitionStatus $status, string $startsOn, string $endsOn): void
    {
        $this->otherTrip($status, ['vehicle_id' => $this->vehicle->id]);
        $draft = $this->draft(['vehicle_id' => $this->vehicle->id, 'starts_on' => $startsOn, 'ends_on' => $endsOn]);

        $this->send($draft)->assertSessionHasErrors(['requisition' => "JMC Vigus ABC-123: ya está ocupado del 15/12/2026 al 17/12/2026 por Ana Ruiz.\nElige otro o cambia las fechas del viaje."]);

        $this->assertSame(RequisitionStatus::Draft, $draft->refresh()->status);
    }

    /**
     * @return array<string, array{RequisitionStatus, string, string}>
     */
    public static function tripsOnTheSameDays(): array
    {
        return [
            'sent, leaving on its last day' => [RequisitionStatus::Submitted, '2026-12-17', '2026-12-20'],
            'approved, returning on its first day' => [RequisitionStatus::Approved, '2026-12-13', '2026-12-15'],
            'deposited, inside its days' => [RequisitionStatus::AdvanceReceived, '2026-12-16', '2026-12-16'],
        ];
    }

    #[DataProvider('tripsThatLeaveItFree')]
    public function test_the_vehicle_is_free_on_other_days_or_when_the_other_trip_is_not_waiting_or_under_way(RequisitionStatus $status, string $startsOn): void
    {
        $this->otherTrip($status, ['vehicle_id' => $this->vehicle->id]);
        $draft = $this->draft(['vehicle_id' => $this->vehicle->id, 'starts_on' => $startsOn, 'ends_on' => '2026-12-19']);

        $this->send($draft)->assertSessionHasNoErrors();

        $this->assertSame(RequisitionStatus::Submitted, $draft->refresh()->status);
    }

    /**
     * @return array<string, array{RequisitionStatus, string}>
     */
    public static function tripsThatLeaveItFree(): array
    {
        return [
            'the day after' => [RequisitionStatus::Approved, '2026-12-18'],
            'draft' => [RequisitionStatus::Draft, '2026-12-16'],
            'rejected' => [RequisitionStatus::Rejected, '2026-12-16'],
            'cancelled' => [RequisitionStatus::Cancelled, '2026-12-16'],
            'closed' => [RequisitionStatus::Closed, '2026-12-16'],
        ];
    }

    public function test_a_vehicle_chosen_for_the_fuel_is_occupied_too(): void
    {
        $other = $this->otherTrip(RequisitionStatus::Submitted);
        RequisitionItem::factory()->for($other)->create(['vehicle_id' => $this->vehicle->id]);
        $draft = $this->draft();
        RequisitionItem::factory()->for($draft)->create(['vehicle_id' => $this->vehicle->id]);

        $this->send($draft)->assertSessionHasErrors('requisition');
    }

    public function test_recording_the_return_frees_the_vehicle_the_same_day(): void
    {
        $other = $this->otherTrip(RequisitionStatus::AdvanceReceived, ['vehicle_id' => $this->vehicle->id]);
        VehicleInspection::factory()->for($other)->for($this->vehicle)->create(['inspected_at' => now(), 'departure_km' => 100, 'arrival_km' => 500]);
        $draft = $this->draft(['vehicle_id' => $this->vehicle->id, 'starts_on' => '2026-12-17', 'ends_on' => '2026-12-18']);

        $this->send($draft)->assertSessionHasNoErrors();
    }

    public function test_a_vehicle_that_has_not_returned_after_the_trip_only_warns(): void
    {
        $other = $this->otherTrip(RequisitionStatus::AdvanceReceived, ['vehicle_id' => $this->vehicle->id, 'starts_on' => '2026-12-07', 'ends_on' => '2026-12-09']);
        VehicleInspection::factory()->for($other)->for($this->vehicle)->create(['inspected_at' => now(), 'departure_km' => 100]);
        $draft = $this->draft(['vehicle_id' => $this->vehicle->id]);

        $this->actingAs($this->requester)
            ->get(route('requisitions.show', $draft))
            ->assertInertia(fn (Assert $page) => $page
                ->where('itemForm.vehicles.0.bookings', [[
                    'number' => $other->number,
                    'requester' => 'Ana Ruiz',
                    'starts_on' => '2026-12-07',
                    'ends_on' => '2026-12-09',
                    'is_overdue' => true,
                ]]));

        $this->send($draft)->assertSessionHasNoErrors();
    }

    public function test_the_first_trip_sent_keeps_the_equipment(): void
    {
        EquipmentLoan::factory()->for($this->equipment)->for($this->otherTrip(RequisitionStatus::Submitted))->create();
        $draft = $this->draft();

        $this->actingAs($this->equipmentKeeper())
            ->put(route('requisitions.equipment.update', $draft), ['equipment' => [$this->equipment->id]])
            ->assertSessionHasErrors(['equipment' => 'Ultrasonido ya está ocupado en esas fechas.']);

        // It was free when the draft chose it.
        EquipmentLoan::factory()->for($this->equipment)->for($draft)->create();

        $this->send($draft)->assertSessionHasErrors('requisition');
    }

    public function test_equipment_that_has_not_returned_after_the_trip_only_warns_even_with_the_trip_closed(): void
    {
        $other = $this->otherTrip(RequisitionStatus::Closed, ['starts_on' => '2026-12-07', 'ends_on' => '2026-12-09']);
        EquipmentLoan::factory()->for($this->equipment)->for($other)->out()->create();
        $draft = $this->draft();

        $this->actingAs($this->equipmentKeeper())
            ->put(route('requisitions.equipment.update', $draft), ['equipment' => [$this->equipment->id]])
            ->assertSessionHasNoErrors();

        $this->get(route('requisitions.show', $draft))
            ->assertInertia(fn (Assert $page) => $page->where('equipmentOptions.0.bookings.0.is_overdue', true));
    }

    /**
     * Whoever assigns the equipment to the trips.
     */
    private function equipmentKeeper(): User
    {
        return User::factory()->create()->assignRole(Role::Coordinator);
    }

    /**
     * A trip of another person, from 15 to 17 December unless told otherwise.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function otherTrip(RequisitionStatus $status, array $attributes = []): Requisition
    {
        return Requisition::factory()
            ->for(User::factory()->create(['name' => 'Ana Ruiz']), 'requester')
            ->create(['status' => $status, 'starts_on' => '2026-12-15', 'ends_on' => '2026-12-17', ...$attributes]);
    }

    /**
     * A draft of the requester, ready to be sent, for 16 December unless told otherwise.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function draft(array $attributes = []): Requisition
    {
        $draft = Requisition::factory()->for($this->requester, 'requester')->create(['starts_on' => '2026-12-16', 'ends_on' => '2026-12-16', ...$attributes]);
        RequisitionItem::factory()->for($draft)->create();

        return $draft;
    }

    private function send(Requisition $draft): TestResponse
    {
        return $this->actingAs($this->requester)->post(route('requisitions.submission.store', $draft), ['terms' => 'on']);
    }
}
