<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentLoanStatus;
use App\Enums\RequisitionStatus;
use App\Enums\Role;
use App\Models\Equipment;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\Requisition;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * The equipment of a trip: whoever looks after it assigns it, hands it out and receives it.
 */
class RequisitionEquipmentControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $requester;

    private User $coordinator;

    private Requisition $requisition;

    private Equipment $equipment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->requester = User::factory()->create(['name' => 'Luis Peña'])->assignRole(Role::Requester);
        $this->coordinator = User::factory()->create(['name' => 'Ana Ruiz'])->assignRole(Role::Coordinator);
        $this->requisition = Requisition::factory()->for($this->requester, 'requester')->create(['status' => RequisitionStatus::Approved]);
        $this->equipment = Equipment::factory()->create();
    }

    public function test_whoever_looks_after_the_equipment_assigns_it_to_the_trip(): void
    {
        $dropped = EquipmentLoan::factory()->for($this->requisition)->create();
        $alreadyOut = EquipmentLoan::factory()->for($this->requisition)->out()->create();

        $this->actingAs($this->coordinator)
            ->put(route('requisitions.equipment.update', $this->requisition), ['equipment' => [$this->equipment->id]])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('requisitions.show', $this->requisition))
            ->assertInertiaFlash('toast.message', 'Se guardaron los equipos del viaje.');

        $this->assertModelMissing($dropped);
        $this->assertEqualsCanonicalizing(
            [$alreadyOut->equipment_id, $this->equipment->id],
            $this->requisition->equipmentLoans()->pluck('equipment_id')->all(),
        );
    }

    public function test_choosing_the_same_equipment_again_keeps_the_request(): void
    {
        $loan = EquipmentLoan::factory()->for($this->requisition)->for($this->equipment)->create();

        $this->actingAs($this->coordinator)
            ->put(route('requisitions.equipment.update', $this->requisition), ['equipment' => [$this->equipment->id]])
            ->assertSessionHasNoErrors();

        $this->assertModelExists($loan);
        $this->assertDatabaseCount('equipment_loans', 1);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    #[DataProvider('unusableEquipment')]
    public function test_an_equipment_that_cannot_be_used_is_not_chosen(array $attributes): void
    {
        $this->equipment->update($attributes);

        $this->actingAs($this->coordinator)
            ->put(route('requisitions.equipment.update', $this->requisition), ['equipment' => [$this->equipment->id]])
            ->assertSessionHasErrors(['equipment' => 'UP15000 no está disponible.']);

        $this->assertDatabaseCount('equipment_loans', 0);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function unusableEquipment(): array
    {
        return [
            'inactive' => [['is_active' => false]],
            'in poor condition' => [['condition' => EquipmentCondition::Poor]],
        ];
    }

    public function test_the_requester_does_not_choose_the_equipment(): void
    {
        $this->actingAs($this->requester)
            ->put(route('requisitions.equipment.update', $this->requisition), ['equipment' => [$this->equipment->id]])
            ->assertForbidden();

        $this->assertDatabaseCount('equipment_loans', 0);
    }

    public function test_the_equipment_is_assigned_from_the_draft_and_on_the_own_trip(): void
    {
        $draft = Requisition::factory()->for($this->coordinator, 'requester')->create(['status' => RequisitionStatus::Draft]);

        $this->actingAs($this->coordinator)
            ->put(route('requisitions.equipment.update', $draft), ['equipment' => [$this->equipment->id]])
            ->assertSessionHasNoErrors();

        $this->assertSame([$this->equipment->id], $draft->equipmentLoans()->pluck('equipment_id')->all());
    }

    public function test_a_finished_requisition_does_not_accept_equipment(): void
    {
        $this->requisition->update(['status' => RequisitionStatus::Closed]);

        $this->actingAs($this->coordinator)
            ->put(route('requisitions.equipment.update', $this->requisition), ['equipment' => [$this->equipment->id]])
            ->assertForbidden();
    }

    public function test_equipment_cannot_be_assigned_to_a_non_deductible_requisition(): void
    {
        $this->requisition->update(['is_deductible' => false]);

        $this->actingAs($this->coordinator)
            ->put(route('requisitions.equipment.update', $this->requisition), ['equipment' => [$this->equipment->id]])
            ->assertForbidden();

        $this->actingAs($this->coordinator)
            ->get(route('requisitions.show', $this->requisition))
            ->assertInertia(fn (Assert $page) => $page->where('equipmentOptions', null));
    }

    public function test_whoever_assigns_sees_which_sent_trips_have_each_equipment_occupied(): void
    {
        $lastDay = $this->requisition->ends_on;
        $sent = Requisition::factory()->create(['status' => RequisitionStatus::Submitted, 'starts_on' => $lastDay, 'ends_on' => $lastDay]);
        $draft = Requisition::factory()->create(['starts_on' => $lastDay, 'ends_on' => $lastDay]);
        EquipmentLoan::factory()->for($this->equipment)->for($sent)->create();
        EquipmentLoan::factory()->for($this->equipment)->for($draft)->create();
        EquipmentLoan::factory()->for($this->equipment)->out()->create(['returned_at' => now()]);

        $this->actingAs($this->coordinator)
            ->get(route('requisitions.show', $this->requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->has('equipmentOptions', 1)
                ->has('equipmentOptions.0.bookings', 1)
                ->where('equipmentOptions.0.bookings.0.number', $sent->number)
                ->where('equipmentOptions.0.bookings.0.is_overdue', false));

        $this->actingAs($this->requester)
            ->get(route('requisitions.show', $this->requisition))
            ->assertInertia(fn (Assert $page) => $page->where('equipmentOptions', null));
    }

    public function test_the_equipment_leaves_with_the_checked_articles_and_the_catalog_keeps_how_they_are(): void
    {
        $loan = EquipmentLoan::factory()->for($this->requisition)->for($this->equipment)->create();
        $taken = EquipmentItem::factory()->for($this->equipment)->create(['name' => 'Batería', 'serial_number' => 'BT-0021']);
        $left = EquipmentItem::factory()->for($this->equipment)->create();

        $this->actingAs($this->coordinator)
            ->post(route('equipment-loans.departure.store', $loan), [
                'condition' => 'fair',
                'items' => [
                    $taken->id => ['condition' => 'fair', 'taken' => '1'],
                    $left->id => ['condition' => 'missing', 'comment' => 'No está en la oficina.'],
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('requisitions.show', $this->requisition))
            ->assertInertiaFlash('toast.message', 'Se registró la salida del equipo.');

        $loan->refresh();
        $this->assertSame(EquipmentLoanStatus::Out, $loan->status());
        $this->assertTrue($loan->handedOutBy?->is($this->coordinator));
        $this->assertSame(EquipmentCondition::Fair, $loan->departure_condition);
        $this->assertSame(EquipmentCondition::Fair, $this->equipment->refresh()->condition);
        $item = $loan->items()->sole();
        $this->assertSame('Batería', $item->name);
        $this->assertSame('BT-0021', $item->serial_number);
        $this->assertSame(EquipmentCondition::Fair, $item->condition_out);
        $this->assertSame(EquipmentCondition::Fair, $taken->refresh()->condition);
        $this->assertSame(EquipmentCondition::Missing, $left->refresh()->condition);
    }

    #[TestWith(['poor', EquipmentCondition::Poor])]
    #[TestWith(['missing', EquipmentCondition::Missing])]
    public function test_an_equipment_found_broken_or_lost_stays_and_the_catalog_says_so(string $found, EquipmentCondition $condition): void
    {
        $loan = EquipmentLoan::factory()->for($this->requisition)->for($this->equipment)->create();

        $this->actingAs($this->coordinator)
            ->post(route('equipment-loans.departure.store', $loan), ['condition' => $found, 'notes' => 'Nadie avisó.'])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'El equipo no salió: quedó como no disponible.');

        $this->assertSame(EquipmentLoanStatus::Requested, $loan->refresh()->status());
        $this->assertSame($condition, $this->equipment->refresh()->condition);
    }

    public function test_the_equipment_does_not_leave_before_the_requisition_is_authorized(): void
    {
        $this->requisition->update(['status' => RequisitionStatus::Submitted]);
        $loan = EquipmentLoan::factory()->for($this->requisition)->for($this->equipment)->create();

        $this->actingAs($this->coordinator)
            ->post(route('equipment-loans.departure.store', $loan), ['condition' => 'good'])
            ->assertSessionHasErrors(['equipment' => 'La requisición debe estar autorizada para entregar el equipo.']);

        $this->assertSame(EquipmentLoanStatus::Requested, $loan->refresh()->status());
    }

    public function test_the_equipment_is_only_out_on_one_trip_at_a_time(): void
    {
        EquipmentLoan::factory()->for($this->equipment)->out()->create();
        $loan = EquipmentLoan::factory()->for($this->requisition)->for($this->equipment)->create();

        $this->actingAs($this->coordinator)
            ->post(route('equipment-loans.departure.store', $loan), ['condition' => 'good'])
            ->assertSessionHasErrors(['equipment' => 'Este equipo todavía no regresa de otro viaje.']);

        $this->assertSame(EquipmentLoanStatus::Requested, $loan->refresh()->status());
    }

    public function test_the_equipment_does_not_leave_twice(): void
    {
        $loan = EquipmentLoan::factory()->for($this->requisition)->for($this->equipment)->out()->create();

        $this->actingAs($this->coordinator)
            ->post(route('equipment-loans.departure.store', $loan), ['condition' => 'good'])
            ->assertSessionHasErrors(['equipment' => 'Este equipo ya se entregó.']);
    }

    public function test_every_article_is_checked_and_what_is_missing_does_not_leave(): void
    {
        $loan = EquipmentLoan::factory()->for($this->requisition)->for($this->equipment)->create();
        $unchecked = EquipmentItem::factory()->for($this->equipment)->create();
        $missing = EquipmentItem::factory()->for($this->equipment)->create();

        $this->actingAs($this->coordinator)
            ->post(route('equipment-loans.departure.store', $loan), [
                'condition' => 'poor',
                'items' => [$missing->id => ['condition' => 'missing', 'taken' => '1']],
            ])
            ->assertSessionHasErrors([
                'notes' => 'Explica qué pasó con el equipo.',
                "items.{$missing->id}.comment" => 'Explica qué pasó con este artículo.',
                "items.{$unchecked->id}.condition" => 'Elige cómo está este artículo.',
                "items.{$missing->id}.taken" => 'Este artículo falta: no se puede entregar.',
            ]);

        $this->assertSame(EquipmentLoanStatus::Requested, $loan->refresh()->status());
        $this->assertSame(EquipmentCondition::Good, $missing->refresh()->condition);
    }

    public function test_an_article_of_another_equipment_does_not_leave_nor_change(): void
    {
        $loan = EquipmentLoan::factory()->for($this->requisition)->for($this->equipment)->create();
        $fromAnother = EquipmentItem::factory()->create();

        $this->actingAs($this->coordinator)
            ->post(route('equipment-loans.departure.store', $loan), [
                'condition' => 'good',
                'items' => [$fromAnother->id => ['condition' => 'poor', 'taken' => '1']],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, $loan->items()->count());
        $this->assertSame(EquipmentCondition::Good, $fromAnother->refresh()->condition);
    }

    public function test_the_equipment_comes_back_and_the_catalog_keeps_how_it_is(): void
    {
        $battery = EquipmentItem::factory()->for($this->equipment)->create();
        $cable = EquipmentItem::factory()->for($this->equipment)->create();
        $loan = EquipmentLoan::factory()->for($this->requisition)->for($this->equipment)->out()->create();
        $loanBattery = $loan->items()->create(['equipment_item_id' => $battery->id, 'name' => 'Batería', 'condition_out' => 'good']);
        $loanCable = $loan->items()->create(['equipment_item_id' => $cable->id, 'name' => 'Cable', 'condition_out' => 'good']);

        $this->actingAs($this->coordinator)
            ->post(route('equipment-loans.return.store', $loan), [
                'condition' => 'fair',
                'notes' => 'Regresó con golpes leves.',
                'items' => [
                    $loanBattery->id => ['condition' => 'good'],
                    $loanCable->id => ['condition' => 'missing', 'comment' => 'Se quedó en planta.'],
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('requisitions.show', $this->requisition))
            ->assertInertiaFlash('toast.message', 'Se registró la devolución del equipo.');

        $loan->refresh();
        $this->assertSame(EquipmentLoanStatus::Returned, $loan->status());
        $this->assertTrue($loan->receivedBy?->is($this->coordinator));
        $this->assertSame('Regresó con golpes leves.', $loan->return_notes);
        $this->assertSame('Se quedó en planta.', $loanCable->refresh()->comment);
        $this->assertSame(EquipmentCondition::Fair, $this->equipment->refresh()->condition);
        $this->assertSame(EquipmentCondition::Good, $battery->refresh()->condition);
        $this->assertSame(EquipmentCondition::Missing, $cable->refresh()->condition);

        $this->actingAs($this->requester)
            ->get(route('requisitions.show', $this->requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->where('equipmentLoans.0.status', 'returned')
                ->where('equipmentLoans.0.received_by', 'Ana Ruiz')
                ->where('equipmentLoans.0.items.1.condition_in_label', 'Falta'));
    }

    public function test_the_equipment_can_come_back_after_the_requisition_is_closed(): void
    {
        $this->requisition->update(['status' => RequisitionStatus::Closed]);
        $loan = EquipmentLoan::factory()->for($this->requisition)->for($this->equipment)->out()->create();

        $this->actingAs($this->coordinator)
            ->post(route('equipment-loans.return.store', $loan), ['condition' => 'good'])
            ->assertSessionHasNoErrors();

        $this->assertSame(EquipmentLoanStatus::Returned, $loan->refresh()->status());
    }

    public function test_every_article_is_reviewed_and_what_comes_back_wrong_is_explained(): void
    {
        $loan = EquipmentLoan::factory()->for($this->requisition)->for($this->equipment)->out()->create();
        $unanswered = $loan->items()->create(['name' => 'Batería', 'condition_out' => 'good']);
        $missing = $loan->items()->create(['name' => 'Cable', 'condition_out' => 'good']);

        $this->actingAs($this->coordinator)
            ->post(route('equipment-loans.return.store', $loan), [
                'condition' => 'poor',
                'items' => [$missing->id => ['condition' => 'missing']],
            ])
            ->assertSessionHasErrors([
                'notes' => 'Explica cómo regresó el equipo.',
                "items.{$unanswered->id}.condition" => 'Elige cómo regresó este artículo.',
                "items.{$missing->id}.comment" => 'Explica qué pasó con este artículo.',
            ]);

        $this->assertSame(EquipmentLoanStatus::Out, $loan->refresh()->status());
    }

    public function test_an_equipment_that_is_not_out_cannot_come_back(): void
    {
        $loan = EquipmentLoan::factory()->for($this->requisition)->for($this->equipment)->create();

        $this->actingAs($this->coordinator)
            ->post(route('equipment-loans.return.store', $loan), ['condition' => 'poor', 'notes' => 'Golpeado.'])
            ->assertSessionHasErrors(['equipment' => 'Este equipo no está en campo.']);

        $this->assertSame(EquipmentCondition::Good, $this->equipment->refresh()->condition);
    }

    #[DataProvider('whoManagesEquipment')]
    public function test_nobody_hands_out_or_receives_the_equipment_of_their_own_trip(Role $role): void
    {
        $user = User::factory()->create()->assignRole($role);
        $ownTrip = Requisition::factory()->for($user, 'requester')->create(['status' => RequisitionStatus::Approved]);
        $requested = EquipmentLoan::factory()->for($ownTrip)->create();
        $out = EquipmentLoan::factory()->for($ownTrip)->out()->create();

        $this->actingAs($user)->post(route('equipment-loans.departure.store', $requested))->assertForbidden();
        $this->post(route('equipment-loans.return.store', $out), ['condition' => 'good'])->assertForbidden();

        $this->get(route('requisitions.show', $ownTrip))
            ->assertInertia(fn (Assert $page) => $page
                ->where('equipmentLoans.0.can_hand_out', false)
                ->where('equipmentLoans.1.can_receive', false));
    }

    /**
     * @return array<string, array{Role}>
     */
    public static function whoManagesEquipment(): array
    {
        return [
            'coordinator' => [Role::Coordinator],
            'manager' => [Role::Manager],
            'administrator' => [Role::Admin],
        ];
    }

    public function test_the_requester_does_not_hand_out_equipment(): void
    {
        $loan = EquipmentLoan::factory()->create();

        $this->actingAs($this->requester)
            ->post(route('equipment-loans.departure.store', $loan))
            ->assertForbidden();
    }
}
