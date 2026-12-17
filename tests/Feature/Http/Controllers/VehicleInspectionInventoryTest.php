<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\InspectionResult;
use App\Enums\RequisitionStatus;
use App\Enums\Role;
use App\Enums\VehicleCheckPoint;
use App\Enums\VehicleItemStatus;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleInspection;
use App\Models\VehicleItem;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * What the vehicle carries is checked when it leaves on a trip and when it comes back.
 */
class VehicleInspectionInventoryTest extends TestCase
{
    use RefreshDatabase;

    private User $requester;

    private Requisition $requisition;

    private VehicleInspection $inspection;

    private VehicleItem $jack;

    private VehicleItem $extinguisher;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seed(RolePermissionSeeder::class);
        $this->requester = User::factory()->create(['name' => 'Luis Peña'])->assignRole(Role::Requester);
        $vehicle = Vehicle::factory()->create();
        $this->jack = VehicleItem::factory()->for($vehicle)->create(['name' => 'Gato']);
        $this->extinguisher = VehicleItem::factory()->for($vehicle)->create(['name' => 'Extintor']);
        $this->requisition = Requisition::factory()->for($this->requester, 'requester')->create(['status' => RequisitionStatus::Approved]);
        RequisitionItem::factory()->for($this->requisition)->create(['vehicle_id' => $vehicle->id]);
        $this->inspection = VehicleInspection::factory()
            ->for($this->requisition)
            ->for($vehicle)
            ->for($this->requester, 'inspector')
            ->create();
    }

    public function test_every_article_is_checked_before_leaving_and_what_got_lost_is_explained(): void
    {
        $this->leave(['articles' => [$this->extinguisher->id => ['status' => 'missing']]])
            ->assertSessionHasErrors([
                "articles.{$this->jack->id}.status" => 'Marca si el vehículo lo lleva y cómo está.',
                "articles.{$this->extinguisher->id}.comment" => 'Explica qué pasó con este artículo.',
            ]);

        $this->assertTrue($this->inspection->refresh()->isPending());
    }

    public function test_what_is_found_before_leaving_updates_the_inventory_and_its_history(): void
    {
        $this->leave($this->answers(['extinguisher' => ['status' => 'missing', 'comment' => ' No está en la cajuela ']]))
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Se guardó la revisión. Un punto requiere atención.');

        $this->assertSame(VehicleItemStatus::Missing, $this->extinguisher->refresh()->status);
        $this->get(route('requisitions.show', $this->requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->where('vehicleInspections.0.inspection.attention_count', 1)
                ->where('vehicleInspections.0.inspection.articles.1.problem', null)
                ->where('vehicleInspections.0.inspection.articles.0.name', 'Extintor')
                ->where('vehicleInspections.0.inspection.articles.0.departure_status', 'missing')
                ->where('vehicleInspections.0.inspection.articles.0.problem', 'falta')
                ->where('vehicleInspections.0.inspection.articles.0.problem_comment', 'No está en la cajuela'));

        $this->actingAs(User::factory()->create()->assignRole(Role::Manager))
            ->get(route('vehicles.items.index', $this->inspection->vehicle_id))
            ->assertInertia(fn (Assert $page) => $page
                ->has('events.data', 1)
                ->where('events.data.0.type_label', 'Revisión al salir')
                ->where('events.data.0.reason', 'No está en la cajuela')
                ->where('events.data.0.changes', [['field' => 'Estado', 'from' => 'Bueno', 'to' => 'Falta']])
                ->where('events.data.0.trip.requester', 'Luis Peña'));
    }

    public function test_what_was_already_missing_needs_no_explanation_and_is_not_news(): void
    {
        $this->extinguisher->update(['status' => VehicleItemStatus::Missing]);

        $this->leave($this->answers(['extinguisher' => ['status' => 'missing']]))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('vehicle_item_events', 0);
    }

    public function test_saving_the_same_answers_again_does_not_undo_a_replacement(): void
    {
        $answers = $this->answers(['extinguisher' => ['status' => 'missing', 'comment' => 'No está']]);
        $this->leave($answers)->assertSessionHasNoErrors();
        $this->extinguisher->refresh()->update(['status' => VehicleItemStatus::Good]);

        $this->leave($answers)->assertSessionHasNoErrors();

        $this->assertSame(VehicleItemStatus::Good, $this->extinguisher->refresh()->status);
        $this->assertSame(2, $this->inspection->itemChecks()->count());
    }

    public function test_what_left_has_to_come_back_and_what_got_lost_on_the_trip_is_explained(): void
    {
        $this->jack->update(['status' => VehicleItemStatus::Missing]);
        $this->leave($this->answers(['jack' => ['status' => 'missing']]))->assertSessionHasNoErrors();

        $this->comeBack([])->assertSessionHasErrors(["articles.{$this->extinguisher->id}.status"]);
        $this->comeBack([$this->extinguisher->id => ['status' => 'missing']])
            ->assertSessionHasErrors(["articles.{$this->extinguisher->id}.comment"])
            ->assertSessionDoesntHaveErrors(["articles.{$this->jack->id}.status"]);
        $this->comeBack([$this->extinguisher->id => ['status' => 'missing', 'comment' => 'Se usó en la planta']])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.type', 'warning')
            ->assertInertiaFlash('toast.message', 'Se registró el regreso: 350 km recorridos. Un artículo de su inventario falta o regresó en mal estado.');

        $this->assertSame(VehicleItemStatus::Missing, $this->extinguisher->refresh()->status);
        $event = $this->inspection->vehicle()->firstOrFail()->itemEvents()->sole();
        $this->assertSame('Revisión al regresar', $event->type->label());
        $this->assertSame('Se usó en la planta', $event->reason);
        $this->get(route('requisitions.show', $this->requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->where('vehicleInspections.0.inspection.attention_count', 2)
                ->where('vehicleInspections.0.inspection.articles.0.problem', 'falta al regresar')
                ->where('vehicleInspections.0.inspection.articles.0.problem_comment', 'Se usó en la planta'));
    }

    public function test_what_left_in_poor_condition_is_asked_again_but_it_is_not_news(): void
    {
        $this->leave($this->answers(['jack' => ['status' => 'poor', 'comment' => 'No sube']]))->assertSessionHasNoErrors();

        $this->comeBack([
            $this->jack->id => ['status' => 'poor'],
            $this->extinguisher->id => ['status' => 'good'],
        ])->assertSessionHasNoErrors()->assertInertiaFlash('toast.type', 'success');

        $this->get(route('requisitions.show', $this->requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->where('vehicleInspections.0.inspection.articles.1.problem', 'en mal estado')
                ->where('vehicleInspections.0.inspection.articles.1.problem_comment', 'No sube'));
    }

    public function test_what_is_worn_but_still_works_is_not_a_problem(): void
    {
        $this->leave($this->answers(['jack' => ['status' => 'fair']]))->assertSessionHasNoErrors();

        $this->assertSame(VehicleItemStatus::Fair, $this->jack->refresh()->status);
        $this->assertSame(0, $this->jack->vehicle()->firstOrFail()->header()['items_to_replace_count']);
        $this->get(route('requisitions.show', $this->requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->where('vehicleInspections.0.inspection.articles.1.departure_status', 'fair')
                ->where('vehicleInspections.0.inspection.articles.1.problem', null));
    }

    public function test_correcting_the_departure_after_the_return_does_not_change_the_inventory(): void
    {
        $this->leave($this->answers())->assertSessionHasNoErrors();
        $this->comeBack([
            $this->jack->id => ['status' => 'good'],
            $this->extinguisher->id => ['status' => 'good'],
        ])->assertSessionHasNoErrors();

        $this->leave($this->answers(['jack' => ['status' => 'poor', 'comment' => 'Venía oxidado']]))->assertSessionHasNoErrors();

        $this->assertSame(VehicleItemStatus::Good, $this->jack->refresh()->status);
        $this->assertDatabaseCount('vehicle_item_events', 0);
    }

    public function test_a_trip_checked_before_there_was_an_inventory_comes_back_without_it(): void
    {
        $this->inspection->update(['inspected_at' => now(), 'departure_km' => 45200, 'departure_fuel_level' => 'full']);

        $this->comeBack([])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.type', 'success');
    }

    public function test_checking_the_inventory_replaces_the_old_answers_of_the_checklist(): void
    {
        Storage::fake('local');
        $photo = UploadedFile::fake()->image('gato.jpg')->store('vehicle-inspections', 'local');
        $this->inspection->items()->create(['check_point' => VehicleCheckPoint::Jack, 'result' => InspectionResult::NeedsAttention, 'photo_path' => $photo]);

        $this->leave($this->answers())->assertSessionHasNoErrors();

        $this->assertFalse($this->inspection->items()->where('check_point', VehicleCheckPoint::Jack)->exists());
        $this->assertSame(0, $this->inspection->refresh()->attentionCount());
        Storage::disk('local')->assertMissing((string) $photo);
    }

    /**
     * Both articles in good condition, with the given answers instead.
     *
     * @param  array<string, array<string, string>>  $overrides  By the name of the property.
     * @return array{articles: array<int, array<string, string>>}
     */
    private function answers(array $overrides = []): array
    {
        return ['articles' => [
            $this->jack->id => $overrides['jack'] ?? ['status' => 'good'],
            $this->extinguisher->id => $overrides['extinguisher'] ?? ['status' => 'good'],
        ]];
    }

    /**
     * The responsible person fills in the checklist with every point in good condition.
     *
     * @param  array<string, mixed>  $payload
     * @return TestResponse<Response>
     */
    private function leave(array $payload): TestResponse
    {
        $items = [];

        foreach (VehicleCheckPoint::asked() as $point) {
            $items[$point->value] = ['result' => 'ok'];
        }

        return $this->actingAs($this->requester)->put(
            route('requisitions.vehicle-inspections.update', [$this->requisition, $this->inspection]),
            ['departure_km' => 45200, 'departure_fuel_level' => 'full', 'items' => $items, 'shots' => $this->vehicleShots(), ...$payload],
        );
    }

    /**
     * The vehicle comes back without damage.
     *
     * @param  array<int, array<string, string>>  $articles
     * @return TestResponse<Response>
     */
    private function comeBack(array $articles): TestResponse
    {
        return $this->actingAs($this->requester)->put(
            route('requisitions.vehicle-inspections.arrival.update', [$this->requisition, $this->inspection]),
            ['arrival_km' => 45550, 'arrival_fuel_level' => 'half', 'has_damage' => '0', 'articles' => $articles, 'shots' => $this->vehicleShots()],
        );
    }
}
