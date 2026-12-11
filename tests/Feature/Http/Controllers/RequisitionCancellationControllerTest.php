<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\RequisitionStatus;
use App\Enums\Role;
use App\Models\EquipmentLoan;
use App\Models\ExpenseReport;
use App\Models\Requisition;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RequisitionCancellationControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $requester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->requester = User::factory()->create()->assignRole(Role::Requester);
    }

    public function test_the_requester_cancels_a_sent_trip_and_says_why(): void
    {
        $requisition = $this->requisition(RequisitionStatus::Submitted);

        $this->actingAs($this->requester)
            ->post(route('requisitions.cancellation.store', $requisition), ['reason' => '  El cliente pospuso la visita. '])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('requisitions.show', $requisition))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => "Se canceló {$requisition->number}."]);

        $requisition->refresh();
        $this->assertSame(RequisitionStatus::Cancelled, $requisition->status);
        $this->assertTrue($requisition->cancelledBy->is($this->requester));
        $this->assertNotNull($requisition->cancelled_at);
        $this->assertSame('El cliente pospuso la visita.', $requisition->cancellation_reason);
    }

    public function test_the_manager_cancels_an_authorized_trip_of_someone_else(): void
    {
        $manager = User::factory()->create()->assignRole(Role::Manager);
        $requisition = $this->requisition(RequisitionStatus::Approved);

        $this->actingAs($manager)
            ->post(route('requisitions.cancellation.store', $requisition), ['reason' => 'Se suspendió el proyecto.'])
            ->assertSessionHasNoErrors();

        $requisition->refresh();
        $this->assertSame(RequisitionStatus::Cancelled, $requisition->status);
        $this->assertTrue($requisition->cancelledBy->is($manager));
    }

    #[TestWith([Role::Coordinator])]
    #[TestWith([Role::Requester])]
    public function test_nobody_else_cancels_the_trip_of_someone_else(Role $role): void
    {
        $requisition = $this->requisition(RequisitionStatus::Submitted);

        $this->actingAs(User::factory()->create()->assignRole($role))
            ->post(route('requisitions.cancellation.store', $requisition), ['reason' => 'No va.'])
            ->assertForbidden();

        $this->assertSame(RequisitionStatus::Submitted, $requisition->refresh()->status);
    }

    public function test_the_reason_is_required(): void
    {
        $requisition = $this->requisition(RequisitionStatus::Submitted);

        $this->actingAs($this->requester)
            ->post(route('requisitions.cancellation.store', $requisition), ['reason' => '   '])
            ->assertSessionHasErrors(['reason' => 'Escribe por qué se cancela.']);

        $this->assertSame(RequisitionStatus::Submitted, $requisition->refresh()->status);
    }

    #[TestWith([RequisitionStatus::Draft])]
    #[TestWith([RequisitionStatus::AdvanceReceived])]
    #[TestWith([RequisitionStatus::Rejected])]
    #[TestWith([RequisitionStatus::Closed])]
    #[TestWith([RequisitionStatus::Cancelled])]
    public function test_not_even_the_administrator_cancels_it_before_it_is_sent_or_once_the_deposit_is_registered(RequisitionStatus $status): void
    {
        $requisition = $this->requisition($status);

        $this->actingAs(User::factory()->create()->assignRole(Role::Admin))
            ->post(route('requisitions.cancellation.store', $requisition), ['reason' => 'Ya no va.'])
            ->assertSessionHasErrors(['reason' => 'Esta requisición ya no se puede cancelar.']);

        $this->assertSame($status, $requisition->refresh()->status);
    }

    public function test_a_trip_with_an_expense_report_is_settled_instead_of_cancelled(): void
    {
        $requisition = $this->requisition(RequisitionStatus::Approved);
        ExpenseReport::factory()->for($requisition)->create();

        $this->actingAs($this->requester)
            ->post(route('requisitions.cancellation.store', $requisition), ['reason' => 'Ya no va.'])
            ->assertForbidden();

        $this->assertSame(RequisitionStatus::Approved, $requisition->refresh()->status);
    }

    public function test_the_equipment_that_has_not_left_is_taken_off_and_the_one_handed_out_still_has_to_be_returned(): void
    {
        $requisition = $this->requisition(RequisitionStatus::Approved);
        $loan = EquipmentLoan::factory()->out()->for($requisition)->create();
        $requested = EquipmentLoan::factory()->for($requisition)->create();

        $this->actingAs($this->requester)
            ->post(route('requisitions.cancellation.store', $requisition), ['reason' => 'Se suspendió el viaje.'])
            ->assertInertiaFlash('toast', ['type' => 'warning', 'message' => "Se canceló {$requisition->number}. El equipo que ya se entregó sigue pendiente de devolver."]);

        $this->assertNull($loan->refresh()->returned_at);
        $this->assertModelMissing($requested);
    }

    public function test_the_requisition_shows_who_cancelled_it_and_why(): void
    {
        $requisition = $this->requisition(RequisitionStatus::Submitted);

        $this->actingAs($this->requester)
            ->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->where('can.cancel', true)
                ->where('requisition.cancellation', null));

        $this->post(route('requisitions.cancellation.store', $requisition), ['reason' => 'El cliente pospuso la visita.']);

        $this->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->where('can.cancel', false)
                ->where('requisition.cancellation.cancelled_by', $this->requester->name)
                ->where('requisition.cancellation.reason', 'El cliente pospuso la visita.'));
    }

    private function requisition(RequisitionStatus $status): Requisition
    {
        return Requisition::factory()->for($this->requester, 'requester')->create([
            'status' => $status,
            'submitted_at' => $status === RequisitionStatus::Draft ? null : now()->subDay(),
        ]);
    }
}
