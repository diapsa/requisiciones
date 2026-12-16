<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStage;
use App\Enums\ExpenseReportStatus;
use App\Enums\PaymentType;
use App\Enums\RequisitionStatus;
use App\Enums\Role;
use App\Models\Expense;
use App\Models\ExpenseReport;
use App\Models\Payment;
use App\Models\Requisition;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RefundRejectionControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->manager = User::factory()->create()->assignRole(Role::Manager);
    }

    public function test_a_rejected_refund_leaves_the_balance_pending_and_the_requester_registers_it_again(): void
    {
        $refund = $this->registeredRefund();
        $requisition = $refund->requisition()->firstOrFail();

        $this->actingAs($this->manager)
            ->post(route('requisitions.refunds.rejection.store', [$requisition, $refund]), ['reason' => 'La imagen no se lee.'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('requisitions.show', $requisition));

        $this->assertModelExists($refund);
        $this->assertDatabaseHas('approvals', [
            'approvable_type' => 'payment',
            'approvable_id' => $refund->id,
            'approver_id' => $this->manager->id,
            'stage' => ApprovalStage::Refund,
            'decision' => ApprovalDecision::Rejected,
            'comments' => 'La imagen no se lee.',
        ]);

        $this->actingAs($requisition->requester()->firstOrFail())
            ->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->where('settlement.pending_balance', '300.00')
                ->where('settlement.payments.0.is_under_review', false)
                ->where('settlement.payments.0.rejection.reason', 'La imagen no se lee.')
                ->where('settlement.payments.0.rejection.rejected_by', $this->manager->name)
                ->where('can.registerRefund', true));

        $this->post(route('requisitions.refunds.store', $requisition), [
            'expected_balance' => '300.00',
            'paid_on' => today()->toDateString(),
            'payment_method' => 'cash',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, $requisition->payments()->where('type', PaymentType::Refund)->count());
        $this->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page->where('settlement.pending_balance', '0.00'));
    }

    public function test_the_reason_is_required(): void
    {
        $refund = $this->registeredRefund();

        $this->actingAs($this->manager)
            ->post(route('requisitions.refunds.rejection.store', [$refund->requisition_id, $refund]), ['reason' => ''])
            ->assertSessionHasErrors(['reason' => 'Escribe por qué se rechaza.']);
    }

    public function test_only_a_refund_not_yet_rejected_can_be_rejected(): void
    {
        $refund = $this->registeredRefund();
        $requisition = $refund->requisition()->firstOrFail();
        $advance = $requisition->payments()->where('type', PaymentType::Advance)->sole();
        $this->actingAs($this->manager);

        $this->post(route('requisitions.refunds.rejection.store', [$requisition, $refund]), ['reason' => 'No llegó.'])
            ->assertSessionHasNoErrors();

        foreach ([$refund, $advance] as $payment) {
            $this->post(route('requisitions.refunds.rejection.store', [$requisition, $payment]), ['reason' => 'Otra vez.'])
                ->assertSessionHasErrors(['reason' => 'Esta devolución ya no se puede rechazar.']);
        }

        $this->assertDatabaseMissing('approvals', ['comments' => 'Otra vez.']);
    }

    public function test_a_refund_is_not_rejected_once_the_requisition_is_closed(): void
    {
        $refund = $this->registeredRefund();
        $refund->requisition()->firstOrFail()->update(['status' => RequisitionStatus::Closed]);

        $this->actingAs($this->manager)
            ->post(route('requisitions.refunds.rejection.store', [$refund->requisition_id, $refund]), ['reason' => 'No llegó.'])
            ->assertSessionHasErrors(['requisition' => 'Esta requisición ya está cerrada.']);
    }

    public function test_the_refund_of_another_requisition_is_not_found(): void
    {
        $refund = $this->registeredRefund();

        $this->actingAs($this->manager)
            ->post(route('requisitions.refunds.rejection.store', [Requisition::factory()->create(), $refund]), ['reason' => 'No llegó.'])
            ->assertNotFound();
    }

    #[TestWith([Role::Requester])]
    #[TestWith([Role::Coordinator])]
    public function test_only_whoever_closes_balances_rejects_a_refund(Role $role): void
    {
        $refund = $this->registeredRefund();

        $this->actingAs(User::factory()->create()->assignRole($role))
            ->post(route('requisitions.refunds.rejection.store', [$refund->requisition_id, $refund]), ['reason' => 'No llegó.'])
            ->assertForbidden();
    }

    public function test_not_even_an_administrator_rejects_their_own_refund(): void
    {
        $refund = $this->registeredRefund();
        $requester = $refund->requisition()->firstOrFail()->requester()->firstOrFail();

        $this->actingAs($requester->assignRole(Role::Admin))
            ->post(route('requisitions.refunds.rejection.store', [$refund->requisition_id, $refund]), ['reason' => 'No llegó.'])
            ->assertForbidden();
    }

    /**
     * A requisition with 300.00 left over that its requester already registered as returned.
     */
    private function registeredRefund(): Payment
    {
        $requester = User::factory()->create()->assignRole(Role::Requester);
        $requisition = Requisition::factory()->for($requester, 'requester')->create([
            'status' => RequisitionStatus::AdvanceReceived,
        ]);
        Payment::factory()->for($requisition)->create(['amount' => '1500.00']);
        $report = ExpenseReport::factory()->for($requisition)->create(['status' => ExpenseReportStatus::Approved, 'sequence' => 1]);
        Expense::factory()->for($report)->create(['total_amount' => '1200.00']);
        $refund = Payment::factory()->for($requisition)->create(['type' => PaymentType::Refund, 'amount' => '300.00']);
        $refund->approvals()->create([
            'approver_id' => $requester->id,
            'stage' => ApprovalStage::Refund,
            'decision' => ApprovalDecision::Registered,
            'decided_at' => now(),
        ]);

        return $refund;
    }
}
