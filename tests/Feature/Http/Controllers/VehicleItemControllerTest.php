<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\Role;
use App\Enums\VehicleItemEventType;
use App\Enums\VehicleItemStatus;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleItem;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VehicleItemControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $coordinator;

    private Vehicle $vehicle;

    private VehicleItem $jack;

    public function test_the_history_shows_25_per_page_and_can_show_only_one_article(): void
    {
        $cone = VehicleItem::factory()->for($this->vehicle)->create(['name' => 'Cono']);
        $record = fn (VehicleItem $item) => $this->vehicle->itemEvents()->create([
            'vehicle_item_id' => $item->id,
            'item_name' => $item->name,
            'user_id' => $this->coordinator->id,
            'type' => VehicleItemEventType::Edited,
            'changes' => [],
        ]);

        foreach (range(1, 25) as $time) {
            $record($this->jack);
        }

        $record($cone);

        $this->actingAs($this->coordinator)
            ->get(route('vehicles.items.index', $this->vehicle))
            ->assertInertia(fn (Assert $page) => $page
                ->has('events.data', 25)
                ->where('events.total', 26)
                ->where('historySubjects', [
                    ['value' => (string) $cone->id, 'label' => 'Cono'],
                    ['value' => (string) $this->jack->id, 'label' => 'Gato'],
                ])
            );

        $this->get(route('vehicles.items.index', [$this->vehicle, 'history' => $cone->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('events.data', 1)
                ->where('events.data.0.item_name', 'Cono')
            );
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->coordinator = User::factory()->create(['name' => 'Ana Ruiz'])->assignRole(Role::Coordinator);
        $this->vehicle = Vehicle::factory()->create();
        $this->jack = VehicleItem::factory()->for($this->vehicle)->create(['name' => 'Gato']);
    }

    public function test_a_requester_does_not_touch_the_inventory(): void
    {
        $this->actingAs(User::factory()->create()->assignRole(Role::Requester));

        $this->get(route('vehicles.items.index', $this->vehicle))->assertForbidden();
        $this->post(route('vehicles.items.store', $this->vehicle), $this->payload())->assertForbidden();
        $this->put(route('vehicles.items.update', [$this->vehicle, $this->jack]), $this->payload())->assertForbidden();
        $this->delete(route('vehicles.items.destroy', [$this->vehicle, $this->jack]), ['reason' => 'Sobra'])->assertForbidden();
        $this->post(route('vehicles.items.replacement.store', [$this->vehicle, $this->jack]), ['reason' => 'Se compró'])->assertForbidden();

        $this->assertDatabaseCount('vehicle_items', 1);
        $this->assertDatabaseCount('vehicle_item_events', 0);
    }

    public function test_a_coordinator_adds_an_article_and_it_goes_to_the_history(): void
    {
        $this->actingAs($this->coordinator)
            ->post(route('vehicles.items.store', $this->vehicle), $this->payload(['name' => 'Cono', 'status' => 'poor']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('vehicles.items.index', $this->vehicle));

        $this->get(route('vehicles.items.index', $this->vehicle))
            ->assertInertia(fn (Assert $page) => $page
                ->component('vehicles/inventory')
                ->has('items', 2)
                ->where('items.0.name', 'Cono')
                ->where('items.0.status', 'poor')
                ->has('events.data', 1)
                ->where('events.data.0.type_label', 'Alta')
                ->where('events.data.0.item_name', 'Cono')
                ->where('events.data.0.user', 'Ana Ruiz')
                ->where('events.data.0.trip', null));
    }

    public function test_each_piece_has_its_own_status(): void
    {
        $this->actingAs($this->coordinator)
            ->post(route('vehicles.items.store', $this->vehicle), $this->payload(['name' => 'Llanta', 'quantity' => 2]))
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Se agregaron 2 piezas.');
        $second = $this->vehicle->items()->where('number', 2)->sole();

        $this->put(route('vehicles.items.update', [$this->vehicle, $second]), $this->payload(['name' => 'Llanta', 'quantity' => 2, 'status' => 'poor', 'reason' => 'Está ponchada.']))
            ->assertSessionHasNoErrors();

        $this->get(route('vehicles.items.index', $this->vehicle))
            ->assertInertia(fn (Assert $page) => $page
                ->has('items', 3)
                ->where('items.1.name', 'Llanta')
                ->where('items.1.number', 1)
                ->where('items.1.status', 'good')
                ->where('items.2.name', 'Llanta')
                ->where('items.2.number', 2)
                ->where('items.2.status', 'poor')
                ->where('events.data.0.item_name', 'Llanta 2')
                ->where('vehicle.items_to_replace_count', 1));
    }

    public function test_a_piece_like_one_it_already_has_is_numbered_after_it(): void
    {
        $this->actingAs($this->coordinator)
            ->post(route('vehicles.items.store', $this->vehicle), $this->payload())
            ->assertSessionHasNoErrors();

        $this->assertSame(['Gato 1', 'Gato 2'], $this->vehicle->items()->orderBy('number')->get()->map->label()->all());
    }

    public function test_a_new_name_goes_to_all_the_pieces_but_cannot_be_the_one_of_another_article(): void
    {
        VehicleItem::factory()->for($this->vehicle)->create(['name' => 'Extintor']);
        $this->jack->update(['number' => 1]);
        VehicleItem::factory()->for($this->vehicle)->create(['name' => 'Gato', 'number' => 2]);

        $this->actingAs($this->coordinator)
            ->put(route('vehicles.items.update', [$this->vehicle, $this->jack]), $this->payload(['name' => 'Extintor', 'quantity' => 2]))
            ->assertSessionHasErrors(['name' => 'El vehículo ya lleva un artículo con ese nombre.']);
        $this->put(route('vehicles.items.update', [$this->vehicle, $this->jack]), $this->payload(['name' => 'Gato hidráulico', 'quantity' => 2]))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $this->vehicle->items()->where('name', 'Gato hidráulico')->count());
    }

    public function test_pieces_are_added_by_editing_the_quantity_but_not_taken_out(): void
    {
        $this->actingAs($this->coordinator)
            ->put(route('vehicles.items.update', [$this->vehicle, $this->jack]), $this->payload(['quantity' => 3, 'status' => 'poor', 'reason' => 'Ya no levanta.']))
            ->assertSessionHasNoErrors();

        $pieces = $this->vehicle->items()->orderBy('number')->get();
        $this->assertSame(['Gato 1', 'Gato 2', 'Gato 3'], $pieces->map->label()->all());
        $this->assertSame(['poor', 'good', 'good'], $pieces->map(fn (VehicleItem $item): string => $item->status->value)->all());

        $this->put(route('vehicles.items.update', [$this->vehicle, $this->jack]), $this->payload(['quantity' => 2, 'status' => 'poor']))
            ->assertSessionHasErrors(['quantity' => 'Para quitar una pieza, dala de baja en la tabla.']);
    }

    public function test_changing_the_status_needs_a_reason_and_goes_to_the_history(): void
    {
        $this->actingAs($this->coordinator)
            ->put(route('vehicles.items.update', [$this->vehicle, $this->jack]), $this->payload(['status' => 'poor']))
            ->assertSessionHasErrors(['reason' => 'Explica por qué lo cambias.']);
        $this->assertSame(VehicleItemStatus::Good, $this->jack->refresh()->status);

        $this->put(route('vehicles.items.update', [$this->vehicle, $this->jack]), $this->payload(['status' => 'poor', 'reason' => 'Ya no levanta.']))
            ->assertSessionHasNoErrors();

        $event = $this->vehicle->itemEvents()->sole();
        $this->assertSame('Ya no levanta.', $event->reason);
        $this->assertSame([['field' => 'Estado', 'from' => 'Bueno', 'to' => 'Malo']], $event->changes);
    }

    public function test_a_replaced_article_is_good_again(): void
    {
        $this->jack->update(['status' => VehicleItemStatus::Missing, 'serial_number' => 'VIEJO']);

        $this->actingAs($this->coordinator)
            ->post(route('vehicles.items.replacement.store', [$this->vehicle, $this->jack]), ['reason' => 'Se compró uno.', 'serial_number' => 'NUEVO'])
            ->assertSessionHasNoErrors();

        $this->assertSame(VehicleItemStatus::Good, $this->jack->refresh()->status);
        $this->assertSame('NUEVO', $this->jack->serial_number);
        $this->assertSame('Reposición', $this->vehicle->itemEvents()->sole()->type->label());
    }

    public function test_a_retired_article_leaves_the_inventory_but_not_the_history(): void
    {
        $this->actingAs($this->coordinator)
            ->delete(route('vehicles.items.destroy', [$this->vehicle, $this->jack]))
            ->assertSessionHasErrors('reason');
        $this->delete(route('vehicles.items.destroy', [$this->vehicle, $this->jack]), ['reason' => 'Este modelo no lo lleva.'])
            ->assertSessionHasNoErrors();

        $this->assertSoftDeleted($this->jack);
        $this->get(route('vehicles.items.index', $this->vehicle))
            ->assertInertia(fn (Assert $page) => $page
                ->has('items', 0)
                ->where('vehicle.items_to_replace_count', 0)
                ->where('events.data.0.type_label', 'Baja')
                ->where('events.data.0.item_name', 'Gato')
                ->where('events.data.0.reason', 'Este modelo no lo lleva.'));
    }

    public function test_an_article_of_another_vehicle_is_not_found(): void
    {
        $other = Vehicle::factory()->create();

        $this->actingAs($this->coordinator)
            ->put(route('vehicles.items.update', [$other, $this->jack]), $this->payload())
            ->assertNotFound();
        $this->post(route('vehicles.items.replacement.store', [$other, $this->jack]), ['reason' => 'Se compró'])
            ->assertNotFound();
    }

    public function test_the_catalog_says_how_many_articles_to_replace_and_keeps_a_vehicle_with_history(): void
    {
        $this->jack->update(['status' => VehicleItemStatus::Missing]);
        $admin = User::factory()->create()->assignRole(Role::Admin);

        $this->actingAs($admin)
            ->post(route('vehicles.items.store', $this->vehicle), $this->payload())
            ->assertSessionHasNoErrors();
        $this->get(route('vehicles.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('vehicles.0.items_count', 2)
                ->where('vehicles.0.items_to_replace_count', 1));
        $this->get(route('vehicles.items.index', $this->vehicle))
            ->assertInertia(fn (Assert $page) => $page->where('vehicle.items_to_replace_count', 1));
        $this->delete(route('vehicles.destroy', $this->vehicle))
            ->assertInertiaFlash('toast.type', 'error');

        $this->assertModelExists($this->vehicle);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return ['name' => 'Gato', 'quantity' => 1, 'status' => 'good', ...$overrides];
    }
}
