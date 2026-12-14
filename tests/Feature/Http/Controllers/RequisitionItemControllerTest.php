<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\CalculationMethod;
use App\Enums\RequisitionStatus;
use App\Enums\Role;
use App\Models\ExpenseType;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RequisitionItemControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_adds_a_fuel_item_with_the_vehicle_data_and_updates_the_total(): void
    {
        [$requester, $requisition] = $this->draft();
        $fuel = ExpenseType::factory()->create(['calculation_method' => CalculationMethod::FuelByDistance, 'default_unit' => 'CARGA']);
        $vehicle = Vehicle::factory()->create(['tank_capacity_liters' => '41', 'km_per_liter' => '15']);

        $this->actingAs($requester)
            ->post(route('requisitions.items.store', $requisition), [
                'expense_type_id' => $fuel->id,
                'vehicle_id' => $vehicle->id,
                'origin' => 'Saltillo, Coah.',
                'destination' => 'Monterrey, N.L.',
                'distance_km' => '650',
                'fuel_price_per_liter' => '25',
                'quantity' => '2',
                'description' => 'No se guarda',
                'unit_price' => '999',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('requisitions.show', $requisition))
            ->assertInertiaFlash('toast.message', 'Partida agregada.');

        $item = $requisition->items()->sole();
        $this->assertSame('1083.33', $item->unit_price);
        $this->assertSame('2.00', $item->quantity);
        $this->assertSame('2166.67', $item->amount);
        $this->assertSame('15.00', $item->km_per_liter);
        $this->assertSame('41.00', $item->tank_capacity_liters);
        $this->assertSame('CARGA', $item->unit);
        $this->assertNull($item->description);
        $this->assertSame('2166.67', $requisition->refresh()->approved_amount);
    }

    public function test_a_non_deductible_requisition_rejects_a_fuel_item(): void
    {
        [$requester, $requisition] = $this->draft();
        $requisition->update(['is_deductible' => false]);
        $fuel = ExpenseType::factory()->create(['calculation_method' => CalculationMethod::FuelByDistance]);

        $this->actingAs($requester)
            ->post(route('requisitions.items.store', $requisition), [
                'expense_type_id' => $fuel->id,
                'vehicle_id' => Vehicle::factory()->create()->id,
                'origin' => 'Saltillo, Coah.',
                'destination' => 'Monterrey, N.L.',
                'distance_km' => '650',
                'fuel_price_per_liter' => '25',
                'quantity' => '1',
            ])
            ->assertSessionHasErrors(['expense_type_id' => 'La gasolina va en la requisición comprobable.']);

        $this->assertSame(0, $requisition->items()->count());
    }

    public function test_adds_a_meals_item_for_every_person_day_and_meal(): void
    {
        [$requester, $requisition] = $this->draft();
        $meals = ExpenseType::factory()->create(['calculation_method' => CalculationMethod::PerPersonMeals]);

        $this->actingAs($requester)
            ->post(route('requisitions.items.store', $requisition), [
                'expense_type_id' => $meals->id,
                'people_count' => '2',
                'days' => '3',
                'meals_per_day' => '2',
                'unit_price' => '170',
            ])
            ->assertSessionHasNoErrors();

        $item = $requisition->items()->sole();
        $this->assertSame('170.00', $item->unit_price);
        $this->assertSame('6.00', $item->quantity);
        $this->assertSame('2040.00', $item->amount);
        $this->assertSame('2040.00', $requisition->refresh()->approved_amount);
    }

    /**
     * @param  array<string, string>  $payload
     */
    #[DataProvider('invalidItems')]
    public function test_rejects_an_item_without_what_its_expense_type_needs(CalculationMethod $method, array $payload, string $field, string $message): void
    {
        [$requester, $requisition] = $this->draft();
        $expenseType = ExpenseType::factory()->create(['calculation_method' => $method]);

        $this->actingAs($requester)
            ->post(route('requisitions.items.store', $requisition), ['expense_type_id' => (string) $expenseType->id, ...$payload])
            ->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseCount('requisition_items', 0);
    }

    /**
     * @return array<string, array{CalculationMethod, array<string, string>, string, string}>
     */
    public static function invalidItems(): array
    {
        return [
            'fuel without a vehicle' => [
                CalculationMethod::FuelByDistance,
                ['origin' => 'Saltillo', 'destination' => 'Monterrey', 'distance_km' => '86', 'fuel_price_per_liter' => '24.50', 'quantity' => '2'],
                'vehicle_id',
                'Elige el vehículo.',
            ],
            'meals without people' => [
                CalculationMethod::PerPersonMeals,
                ['days' => '3', 'meals_per_day' => '2', 'unit_price' => '170'],
                'people_count',
                'Escribe cuántas personas viajan.',
            ],
            'three meals a day, counting breakfast' => [
                CalculationMethod::PerPersonMeals,
                ['people_count' => '2', 'days' => '3', 'meals_per_day' => '3', 'unit_price' => '170'],
                'meals_per_day',
                'Escribe 1 o 2 comidas al día: comida y cena. El desayuno va en su propia partida.',
            ],
            'a fixed expense without a description' => [
                CalculationMethod::Fixed,
                ['unit_price' => '100', 'quantity' => '1'],
                'description',
                'Describe el gasto.',
            ],
            'a price with three decimals' => [
                CalculationMethod::Fixed,
                ['description' => 'Casetas', 'unit_price' => '10.505', 'quantity' => '1'],
                'unit_price',
                'Escribe un precio mayor a cero, con hasta dos decimales.',
            ],
            'half a night' => [
                CalculationMethod::PerNight,
                ['unit_price' => '950', 'quantity' => '1.5'],
                'quantity',
                'Escribe una cantidad mayor a cero.',
            ],
        ];
    }

    public function test_rejects_an_expense_type_that_cannot_be_requested(): void
    {
        [$requester, $requisition] = $this->draft();
        $notRequestable = ExpenseType::factory()->create(['is_requestable' => false]);

        $this->actingAs($requester)
            ->post(route('requisitions.items.store', $requisition), [
                'expense_type_id' => $notRequestable->id,
                'description' => 'Taxi',
                'unit_price' => '150',
                'quantity' => '1',
            ])
            ->assertSessionHasErrors(['expense_type_id' => 'Elige un tipo de gasto de la lista.']);
    }

    public function test_changing_the_expense_type_of_an_item_clears_the_data_it_no_longer_uses(): void
    {
        [$requester, $requisition] = $this->draft();
        $fuel = ExpenseType::factory()->create(['calculation_method' => CalculationMethod::FuelByDistance]);
        $tolls = ExpenseType::factory()->create(['calculation_method' => CalculationMethod::Fixed, 'default_unit' => 'TICKET']);
        $vehicle = Vehicle::factory()->create(['km_per_liter' => '15']);

        $this->actingAs($requester)->post(route('requisitions.items.store', $requisition), [
            'expense_type_id' => $fuel->id,
            'vehicle_id' => $vehicle->id,
            'origin' => 'Saltillo',
            'destination' => 'Monterrey',
            'distance_km' => '86',
            'fuel_price_per_liter' => '24.50',
            'quantity' => '2',
        ]);
        $item = $requisition->items()->sole();

        $this->actingAs($requester)
            ->put(route('requisitions.items.update', [$requisition, $item]), [
                'expense_type_id' => $tolls->id,
                'description' => 'Caseta Saltillo – Monterrey',
                'unit_price' => '168',
                'quantity' => '2',
            ])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Partida actualizada.');

        $item->refresh();
        $this->assertSame($tolls->id, $item->expense_type_id);
        $this->assertNull($item->vehicle_id);
        $this->assertNull($item->distance_km);
        $this->assertNull($item->km_per_liter);
        $this->assertSame('TICKET', $item->unit);
        $this->assertSame('336.00', $item->amount);
        $this->assertSame('336.00', $requisition->refresh()->approved_amount);
    }

    public function test_removes_an_item_and_updates_the_total(): void
    {
        [$requester, $requisition] = $this->draft();
        $kept = RequisitionItem::factory()->for($requisition)->create(['amount' => '500.00']);
        $removed = RequisitionItem::factory()->for($requisition)->create(['amount' => '250.50']);

        $this->actingAs($requester)
            ->delete(route('requisitions.items.destroy', [$requisition, $removed]))
            ->assertRedirect(route('requisitions.show', $requisition))
            ->assertInertiaFlash('toast.message', 'Partida eliminada.');

        $this->assertModelMissing($removed);
        $this->assertModelExists($kept);
        $this->assertSame('500.00', $requisition->refresh()->approved_amount);
    }

    public function test_items_of_a_sent_requisition_or_of_someone_elses_draft_cannot_be_changed(): void
    {
        [$requester, $requisition] = $this->draft();
        $requisition->update(['status' => RequisitionStatus::Submitted]);
        $submittedItem = RequisitionItem::factory()->for($requisition)->create();
        $someoneElsesItem = RequisitionItem::factory()->create();
        $payload = ['expense_type_id' => ExpenseType::factory()->create()->id, 'description' => 'Casetas', 'unit_price' => '100', 'quantity' => '1'];

        foreach ([$submittedItem, $someoneElsesItem] as $item) {
            $this->actingAs($requester)->post(route('requisitions.items.store', $item->requisition_id), $payload)->assertForbidden();
            $this->actingAs($requester)->put(route('requisitions.items.update', [$item->requisition_id, $item]), $payload)->assertForbidden();
            $this->actingAs($requester)->delete(route('requisitions.items.destroy', [$item->requisition_id, $item]))->assertForbidden();
            $this->assertModelExists($item);
        }
    }

    public function test_an_item_has_to_belong_to_the_requisition_in_the_address(): void
    {
        [$requester, $requisition] = $this->draft();
        $otherDraft = Requisition::factory()->for($requester, 'requester')->create();
        $item = RequisitionItem::factory()->for($otherDraft)->create();

        $this->actingAs($requester)
            ->delete(route('requisitions.items.destroy', [$requisition, $item]))
            ->assertNotFound();

        $this->assertModelExists($item);
    }

    /**
     * A requester with a coordinator and an empty draft.
     *
     * @return array{User, Requisition}
     */
    private function draft(): array
    {
        $this->seed(RolePermissionSeeder::class);
        $requester = User::factory()->create()->assignRole(Role::Requester);

        return [$requester, Requisition::factory()->for($requester, 'requester')->create(['approved_amount' => 0])];
    }
}
