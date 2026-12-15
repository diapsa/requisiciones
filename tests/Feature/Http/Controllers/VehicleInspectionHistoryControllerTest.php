<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\InspectionResult;
use App\Enums\Role;
use App\Enums\VehicleCheckPoint;
use App\Enums\VehicleItemStatus;
use App\Models\Requisition;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleInspection;
use App\Models\VehicleInspectionItem;
use App\Models\VehicleItem;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VehicleInspectionHistoryControllerTest extends TestCase
{
    use RefreshDatabase;

    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->vehicle = Vehicle::factory()->create(['model' => 'Nissan NP300']);
    }

    public function test_lists_the_filled_in_checks_of_the_vehicle_from_the_most_recent_with_what_needed_attention(): void
    {
        $inspector = User::factory()->create(['name' => 'Raúl Ortega']);
        $older = $this->filledInspection('2026-10-05', ['departure_km' => 40000, 'arrival_km' => 40350]);
        $recent = $this->filledInspection('2026-11-20', ['inspector_id' => $inspector->id, 'arrival_damage' => 'Rayón en la puerta']);
        VehicleInspectionItem::factory()->for($recent)->create([
            'check_point' => VehicleCheckPoint::Tires,
            'result' => InspectionResult::NeedsAttention,
            'comment' => 'Llanta trasera baja',
        ]);
        $extinguisher = $recent->itemChecks()->create([
            'vehicle_item_id' => VehicleItem::factory()->for($this->vehicle)->create()->id,
            'name' => 'Extintor',
            'departure_status' => VehicleItemStatus::Good,
            'arrival_status' => VehicleItemStatus::Missing,
            'arrival_comment' => 'Se usó en la planta',
        ]);
        VehicleInspection::factory()->for($this->vehicle)->create();
        $this->filledInspection('2026-11-25', ['vehicle_id' => Vehicle::factory()->create()->id]);

        $this->actingAs(User::factory()->create()->assignRole(Role::Coordinator))
            ->get(route('vehicles.inspections.index', $this->vehicle))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('vehicles/inspections')
                ->where('vehicle.model', 'Nissan NP300')
                ->has('inspections.data', 2)
                ->where('inspections.data.0.id', $recent->id)
                ->where('inspections.data.0.number', $recent->requisition?->number)
                ->where('inspections.data.0.inspector', 'Raúl Ortega')
                ->where('inspections.data.0.inspected_on', '2026-11-20')
                ->where('inspections.data.0.arrival_damage', 'Rayón en la puerta')
                ->where('inspections.data.0.attention', [
                    ['id' => 'point-'.$recent->items()->sole()->id, 'label' => 'Presión y desgaste de los neumáticos', 'comment' => 'Llanta trasera baja'],
                    ['id' => "article-{$extinguisher->id}", 'label' => 'Extintor (falta al regresar)', 'comment' => 'Se usó en la planta'],
                ])
                ->where('inspections.data.1.id', $older->id)
                ->where('inspections.data.1.distance_km', 350)
                ->where('inspections.data.1.attention', []));
    }

    public function test_the_history_shows_25_checks_per_page(): void
    {
        foreach (range(1, 26) as $day) {
            $this->filledInspection(sprintf('2026-10-%02d', $day));
        }

        $this->actingAs(User::factory()->create()->assignRole(Role::Coordinator))
            ->get(route('vehicles.inspections.index', $this->vehicle))
            ->assertInertia(fn (Assert $page) => $page
                ->has('inspections.data', 25)
                ->where('inspections.total', 26)
                ->where('inspections.data.0.inspected_on', '2026-10-26')
            );
    }

    public function test_a_requester_does_not_see_the_history(): void
    {
        $this->actingAs(User::factory()->create()->assignRole(Role::Requester))
            ->get(route('vehicles.inspections.index', $this->vehicle))
            ->assertForbidden();
    }

    /**
     * A checklist of the test vehicle filled in on the given day, without any point that needs attention.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function filledInspection(string $inspectedOn, array $attributes = []): VehicleInspection
    {
        return VehicleInspection::factory()
            ->for($this->vehicle)
            ->for(Requisition::factory())
            ->create(['inspected_at' => "{$inspectedOn} 09:00:00", 'departure_km' => 45200, ...$attributes]);
    }
}
