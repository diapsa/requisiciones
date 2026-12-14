<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentEventType;
use App\Enums\RequisitionStatus;
use App\Enums\Role;
use App\Models\Equipment;
use App\Models\EquipmentEvent;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\Requisition;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * The controls that keep track of the equipment: its history, the confirmation of what was handed out, the inventory
 * reviews and the list of what is pending (docs/reglas-de-negocio.md#equipos).
 */
class EquipmentTrackingTest extends TestCase
{
    use RefreshDatabase;

    private User $requester;

    private User $coordinator;

    private Equipment $equipment;

    private EquipmentItem $battery;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->requester = User::factory()->create(['name' => 'Luis Peña'])->assignRole(Role::Requester);
        $this->coordinator = User::factory()->create(['name' => 'Ana Ruiz'])->assignRole(Role::Coordinator);
        $this->equipment = Equipment::factory()->create();
        $this->battery = EquipmentItem::factory()->for($this->equipment)->create(['name' => 'Batería']);
    }

    public function test_the_history_shows_25_per_page_and_only_what_happened_to_the_chosen_part(): void
    {
        $charger = EquipmentItem::factory()->for($this->equipment)->create(['name' => 'Cargador']);
        $record = fn (?EquipmentItem $item, ?string $name) => $this->equipment->events()->create([
            'equipment_item_id' => $item?->id,
            'item_name' => $name,
            'user_id' => $this->coordinator->id,
            'type' => EquipmentEventType::Edited,
            'changes' => [],
        ]);

        foreach (range(1, 26) as $time) {
            $record($this->battery, 'Batería');
        }

        $record($charger, 'Cargador viejo');
        $record($charger, 'Cargador');
        $record(null, null);

        $nextPage = $this->actingAs($this->coordinator)
            ->get(route('equipment.show', $this->equipment))
            ->assertInertia(fn (Assert $page) => $page
                ->has('events.data', 25)
                ->where('events.total', 29)
                ->where('historySubject', null)
                ->where('historySubjects', [
                    ['value' => 'equipment', 'label' => 'Solo el equipo'],
                    ['value' => (string) $this->battery->id, 'label' => 'Batería'],
                    ['value' => (string) $charger->id, 'label' => 'Cargador'],
                ])
            )
            ->inertiaProps('events.next_page_url');

        $this->assertIsString($nextPage);
        $this->assertStringContainsString('history_page=2', $nextPage);
        $this->assertStringEndsWith('#history', $nextPage);

        $this->get(route('equipment.show', [$this->equipment, 'history' => $charger->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('historySubject', (string) $charger->id)
                ->has('events.data', 2)
                ->where('events.data.0.item_name', 'Cargador')
            );

        $this->get(route('equipment.show', [$this->equipment, 'history' => 'equipment']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('events.data', 1)
                ->where('events.data.0.item_id', null)
            );

        $this->get(route('equipment.show', [$this->equipment, 'history' => 999999]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('historySubject', null)
                ->where('events.total', 29)
            );
    }

    public function test_the_history_says_who_changed_an_article_and_why(): void
    {
        $this->actingAs($this->coordinator)
            ->put(route('equipment.items.update', [$this->equipment, $this->battery]), $this->batteryPayload([
                'condition' => 'missing',
                'reason' => 'No está en la caja fuerte.',
            ]))
            ->assertSessionHasNoErrors();

        $this->get(route('equipment.show', $this->equipment))
            ->assertInertia(fn (Assert $page) => $page
                ->has('events.data', 1)
                ->where('events.data.0.type_label', 'Edición')
                ->where('events.data.0.item_name', 'Batería')
                ->where('events.data.0.user', 'Ana Ruiz')
                ->where('events.data.0.reason', 'No está en la caja fuerte.')
                ->where('events.data.0.changes', [['field' => 'Estado', 'from' => 'Bueno', 'to' => 'Falta']]));
    }

    public function test_saving_an_article_without_changes_adds_nothing_to_the_history(): void
    {
        $this->actingAs($this->coordinator)
            ->put(route('equipment.items.update', [$this->equipment, $this->battery]), $this->batteryPayload())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('equipment_events', 0);
    }

    public function test_changing_the_condition_or_the_serial_number_of_an_article_needs_a_reason(): void
    {
        $serialNumber = $this->battery->serial_number;

        $this->actingAs($this->coordinator)
            ->put(route('equipment.items.update', [$this->equipment, $this->battery]), $this->batteryPayload(['condition' => 'fair']))
            ->assertSessionHasErrors(['reason' => 'Explica por qué lo cambias.']);
        $this->put(route('equipment.items.update', [$this->equipment, $this->battery]), $this->batteryPayload(['serial_number' => 'BT-9999']))
            ->assertSessionHasErrors('reason');

        $this->assertSame(EquipmentCondition::Good, $this->battery->refresh()->condition);
        $this->assertSame($serialNumber, $this->battery->serial_number);
    }

    public function test_writing_down_the_serial_number_an_article_did_not_have_needs_no_reason(): void
    {
        $this->battery->update(['serial_number' => null]);

        $this->actingAs($this->coordinator)
            ->put(route('equipment.items.update', [$this->equipment, $this->battery]), $this->batteryPayload(['serial_number' => 'BT-0021']))
            ->assertSessionHasNoErrors();

        $this->assertSame('BT-0021', $this->battery->refresh()->serial_number);
    }

    public function test_changing_the_condition_of_an_equipment_or_deactivating_it_needs_a_reason(): void
    {
        $payload = [
            ...$this->equipment->only(['name', 'description', 'business_unit_id']),
            'place' => 'office',
            'condition' => 'good',
            'is_active' => '1',
        ];

        $this->actingAs($this->coordinator)
            ->put(route('equipment.update', $this->equipment), [...$payload, 'condition' => 'missing'])
            ->assertSessionHasErrors(['reason' => 'Explica por qué lo cambias.']);
        $this->put(route('equipment.update', $this->equipment), [...$payload, 'is_active' => '0'])
            ->assertSessionHasErrors('reason');
        $this->put(route('equipment.update', $this->equipment), [...$payload, 'is_active' => '0', 'reason' => 'Se vendió.'])
            ->assertSessionHasNoErrors();

        $event = EquipmentEvent::query()->sole();
        $this->assertSame('Se vendió.', $event->reason);
        $this->assertContains(['field' => 'Activo', 'from' => 'Sí', 'to' => 'No'], $event->changes);
    }

    public function test_a_retired_article_leaves_the_equipment_but_not_the_history(): void
    {
        $this->actingAs($this->coordinator)
            ->delete(route('equipment.items.destroy', [$this->equipment, $this->battery]))
            ->assertSessionHasErrors(['reason' => 'Explica por qué.']);
        $this->assertNotSoftDeleted($this->battery);

        $this->delete(route('equipment.items.destroy', [$this->equipment, $this->battery]), ['reason' => 'Ya no carga.'])
            ->assertSessionHasNoErrors();

        $this->assertSoftDeleted($this->battery);
        $this->get(route('equipment.show', $this->equipment))
            ->assertInertia(fn (Assert $page) => $page
                ->has('items', 0)
                ->where('events.data.0.type_label', 'Baja')
                ->where('events.data.0.item_name', 'Batería')
                ->where('events.data.0.reason', 'Ya no carga.'));
    }

    public function test_what_comes_back_wrong_stays_in_the_history_with_the_trip(): void
    {
        $loan = $this->loanOut();
        $loanBattery = $loan->items()->sole();

        $this->actingAs($this->coordinator)
            ->post(route('equipment-loans.return.store', $loan), [
                'condition' => 'good',
                'items' => [$loanBattery->id => ['condition' => 'missing', 'comment' => 'Se quedó en planta.']],
            ])
            ->assertSessionHasNoErrors();

        $event = EquipmentEvent::query()->sole();
        $this->assertSame(EquipmentEventType::Returned, $event->type);
        $this->assertSame(EquipmentCondition::Missing, $event->condition);
        $this->assertSame('Se quedó en planta.', $event->reason);
        $this->assertSame($this->battery->id, $event->equipment_item_id);
        $this->assertSame($loan->id, $event->equipment_loan_id);
    }

    public function test_whoever_took_the_equipment_confirms_what_they_were_given(): void
    {
        $loan = $this->loanOut();
        $loanBattery = $loan->items()->sole();

        $this->actingAs($this->requester)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('unconfirmedEquipment', 1)
                ->where('pendingEquipment', null));

        $this->post(route('equipment-loans.confirmation.store', $loan), ['items' => [$loanBattery->id => ['received' => '1']]])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('requisitions.show', $loan->requisition_id));

        $this->assertNotNull($loan->refresh()->confirmed_at);
        $this->assertTrue($loanBattery->refresh()->was_received);
        $this->assertDatabaseCount('equipment_events', 0);
        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->has('unconfirmedEquipment', 0));
    }

    public function test_what_was_not_given_is_explained_and_stays_in_the_history(): void
    {
        $loan = $this->loanOut();
        $loanBattery = $loan->items()->sole();

        $this->actingAs($this->requester)
            ->post(route('equipment-loans.confirmation.store', $loan), ['items' => [$loanBattery->id => ['received' => '0']]])
            ->assertSessionHasErrors(['notes' => 'Explica qué no recibiste.']);
        $this->assertNull($loan->refresh()->confirmed_at);

        $this->post(route('equipment-loans.confirmation.store', $loan), [
            'items' => [$loanBattery->id => ['received' => '0']],
            'notes' => 'El maletín venía sin batería.',
        ])->assertSessionHasNoErrors();

        $this->assertFalse($loanBattery->refresh()->was_received);
        $event = EquipmentEvent::query()->sole();
        $this->assertSame(EquipmentEventType::NotReceived, $event->type);
        $this->assertSame($this->requester->id, $event->user_id);
        $this->assertSame('El maletín venía sin batería.', $event->reason);
    }

    public function test_every_article_is_confirmed_and_only_once(): void
    {
        $loan = $this->loanOut();
        $loanBattery = $loan->items()->sole();

        $this->actingAs($this->requester)
            ->post(route('equipment-loans.confirmation.store', $loan))
            ->assertSessionHasErrors(["items.{$loanBattery->id}.received" => 'Indica si recibiste este artículo.']);

        $loan->update(['confirmed_at' => now()]);
        $this->post(route('equipment-loans.confirmation.store', $loan), ['items' => [$loanBattery->id => ['received' => '1']]])
            ->assertSessionHasErrors(['equipment' => 'Este equipo ya no se puede confirmar.']);
    }

    public function test_an_equipment_that_has_not_left_cannot_be_confirmed(): void
    {
        $loan = EquipmentLoan::factory()->for(Requisition::factory()->for($this->requester, 'requester'))->create();

        $this->actingAs($this->requester)
            ->post(route('equipment-loans.confirmation.store', $loan))
            ->assertSessionHasErrors(['equipment' => 'Este equipo ya no se puede confirmar.']);
    }

    public function test_nobody_confirms_for_whoever_took_the_equipment(): void
    {
        $loan = $this->loanOut();
        $admin = User::factory()->create()->assignRole(Role::Admin);

        $this->actingAs($this->coordinator)->post(route('equipment-loans.confirmation.store', $loan))->assertForbidden();
        $this->actingAs($admin)->post(route('equipment-loans.confirmation.store', $loan))->assertForbidden();

        $this->assertNull($loan->refresh()->confirmed_at);
    }

    public function test_a_review_updates_the_catalog_and_stays_in_the_history(): void
    {
        $this->freezeSecond();

        $this->actingAs($this->coordinator)
            ->post(route('equipment.reviews.store', $this->equipment), [
                'condition' => 'good',
                'items' => [$this->battery->id => ['condition' => 'missing', 'comment' => 'No está en la oficina.']],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('equipment.show', $this->equipment));

        $this->assertTrue(now()->equalTo($this->equipment->refresh()->reviewed_at));
        $this->assertSame(EquipmentCondition::Missing, $this->battery->refresh()->condition);
        $this->assertSame(
            [[null, null], [$this->battery->id, 'No está en la oficina.']],
            EquipmentEvent::query()->where('type', EquipmentEventType::Reviewed)->orderBy('id')->get()
                ->map(fn (EquipmentEvent $event): array => [$event->equipment_item_id, $event->reason])
                ->all(),
        );
    }

    public function test_a_review_answers_for_every_article_and_explains_what_is_newly_wrong(): void
    {
        $alreadyMissing = EquipmentItem::factory()->for($this->equipment)->create(['condition' => EquipmentCondition::Missing]);
        $unanswered = EquipmentItem::factory()->for($this->equipment)->create();

        $this->actingAs($this->coordinator)
            ->post(route('equipment.reviews.store', $this->equipment), [
                'condition' => 'missing',
                'items' => [
                    $this->battery->id => ['condition' => 'poor'],
                    $alreadyMissing->id => ['condition' => 'missing'],
                ],
            ])
            ->assertSessionHasErrors([
                'notes' => 'Explica qué pasó con el equipo.',
                "items.{$this->battery->id}.comment" => 'Explica qué pasó con este artículo.',
                "items.{$unanswered->id}.condition" => 'Elige cómo está este artículo.',
            ])
            ->assertSessionDoesntHaveErrors("items.{$alreadyMissing->id}.comment");

        $this->assertNull($this->equipment->refresh()->reviewed_at);
    }

    public function test_an_equipment_that_is_out_is_not_reviewed(): void
    {
        $this->loanOut();

        $this->actingAs($this->coordinator)
            ->post(route('equipment.reviews.store', $this->equipment), [
                'condition' => 'good',
                'items' => [$this->battery->id => ['condition' => 'good']],
            ])
            ->assertSessionHasErrors(['equipment' => 'Este equipo está en campo: revísalo cuando regrese.']);
    }

    public function test_a_new_piece_takes_the_place_of_the_lost_one(): void
    {
        $this->battery->update(['condition' => EquipmentCondition::Missing, 'serial_number' => 'VIEJA']);

        $this->actingAs($this->coordinator)
            ->post(route('equipment.items.replacement.store', [$this->equipment, $this->battery]), ['serial_number' => 'NUEVA'])
            ->assertSessionHasErrors('reason');
        $this->post(route('equipment.items.replacement.store', [$this->equipment, $this->battery]), [
            'serial_number' => 'NUEVA',
            'reason' => 'Se compró otra.',
        ])->assertSessionHasNoErrors();

        $this->battery->refresh();
        $this->assertSame(EquipmentCondition::Good, $this->battery->condition);
        $this->assertSame('NUEVA', $this->battery->serial_number);
        $event = EquipmentEvent::query()->sole();
        $this->assertSame(EquipmentEventType::Replaced, $event->type);
        $this->assertEqualsCanonicalizing([
            ['field' => 'Estado', 'from' => 'Falta', 'to' => 'Bueno'],
            ['field' => 'Número de serie', 'from' => 'VIEJA', 'to' => 'NUEVA'],
        ], $event->changes);
    }

    public function test_the_pending_list_says_what_is_wrong_and_who_had_it(): void
    {
        $loan = $this->loanOut(['ends_on' => today()->subDay()]);
        $loanBattery = $loan->items()->sole();
        $loan->update(['confirmed_at' => now(), 'confirmation_notes' => 'Venía sin batería.']);
        $loanBattery->update(['was_received' => false]);
        $this->battery->update(['condition' => EquipmentCondition::Missing]);
        $this->battery->lastConditionEvent()->create([
            'equipment_id' => $this->equipment->id,
            'user_id' => $this->coordinator->id,
            'type' => EquipmentEventType::Edited,
            'changes' => [],
            'condition' => EquipmentCondition::Missing,
            'reason' => 'No aparece.',
        ]);
        $forgotten = Equipment::factory()->create(['reviewed_at' => now()->subDays(31), 'created_at' => now()->subYear()]);
        Equipment::factory()->create(['reviewed_at' => now()->subDays(29), 'created_at' => now()->subYear()]);
        $inactive = Equipment::factory()->create(['is_active' => false, 'created_at' => now()->subYear(), 'condition' => EquipmentCondition::Poor]);
        EquipmentItem::factory()->for($inactive)->create(['condition' => EquipmentCondition::Poor]);

        $this->actingAs($this->coordinator)
            ->get(route('equipment.pending'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('equipment/pending')
                ->has('toReplace', 1)
                ->where('toReplace.0.item.id', $this->battery->id)
                ->where('toReplace.0.report.user', 'Ana Ruiz')
                ->where('toReplace.0.report.reason', 'No aparece.')
                ->where('toReplace.0.last_trip.requester', 'Luis Peña')
                ->where('toReplace.0.last_trip.was_received', false)
                ->has('overdue', 1)
                ->where('overdue.0.id', $loan->id)
                ->has('unconfirmed', 1)
                ->where('unconfirmed.0.is_confirmed', true)
                ->where('unconfirmed.0.not_received', [$loanBattery->name])
                ->has('toReview', 1)
                ->where('toReview.0.id', $forgotten->id));

        $this->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('pendingEquipment', ['toReplace' => 1, 'overdue' => 1, 'unconfirmed' => 1, 'toReview' => 1]));
    }

    public function test_what_is_on_time_and_confirmed_is_not_pending(): void
    {
        $loan = $this->loanOut(['ends_on' => today()]);
        $loan->update(['confirmed_at' => now()]);

        $this->actingAs($this->coordinator)
            ->get(route('equipment.pending'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('toReplace', 0)
                ->has('overdue', 0)
                ->has('unconfirmed', 0)
                ->has('toReview', 0));
    }

    public function test_the_requester_does_not_see_or_change_the_controls(): void
    {
        $this->actingAs($this->requester)->get(route('equipment.pending'))->assertForbidden();
        $this->post(route('equipment.reviews.store', $this->equipment), ['condition' => 'good'])->assertForbidden();
        $this->post(route('equipment.items.replacement.store', [$this->equipment, $this->battery]), ['reason' => 'x'])->assertForbidden();
        $this->delete(route('equipment.items.destroy', [$this->equipment, $this->battery]), ['reason' => 'x'])->assertForbidden();

        $this->assertDatabaseCount('equipment_events', 0);
    }

    /**
     * The equipment out with its battery on a trip of the requester.
     *
     * @param  array<string, mixed>  $trip
     */
    private function loanOut(array $trip = []): EquipmentLoan
    {
        $requisition = Requisition::factory()->for($this->requester, 'requester')->create([
            'status' => RequisitionStatus::Approved,
            'starts_on' => today()->subDays(3),
            'ends_on' => today()->addDays(3),
            ...$trip,
        ]);
        $loan = EquipmentLoan::factory()->for($requisition)->for($this->equipment)->out()->create();
        $loan->items()->create([
            'equipment_item_id' => $this->battery->id,
            'name' => 'Batería',
            'condition_out' => EquipmentCondition::Good,
        ]);

        return $loan;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function batteryPayload(array $overrides = []): array
    {
        return [
            ...$this->battery->only(['name', 'serial_number', 'business_unit_id']),
            'place' => $this->battery->place->value,
            'condition' => 'good',
            ...$overrides,
        ];
    }
}
