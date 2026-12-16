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

class BalanceControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->manager = User::factory()->create()->assignRole(Role::Manager);
    }

    public function test_only_users_who_close_settlements_may_open_the_page(): void
    {
        foreach ([Role::Requester, Role::Coordinator] as $role) {
            $this->actingAs(User::factory()->create()->assignRole($role))
                ->get(route('balances.index'))
                ->assertForbidden();
        }

        foreach ([$this->manager, User::factory()->create()->assignRole(Role::Admin)] as $user) {
            $this->actingAs($user)
                ->get(route('balances.index'))
                ->assertInertia(fn (Assert $page) => $page->component('balances/index'));
        }
    }

    public function test_lists_the_exact_amount_still_missing_from_each_authorized_advance(): void
    {
        $withoutDeposit = $this->authorizedRequisition('1500.50');
        $partiallyDeposited = $this->authorizedRequisition('2000.00', RequisitionStatus::AdvanceReceived);
        $partiallyDeposited->update(['is_deductible' => false]);
        Payment::factory()->for($partiallyDeposited)->create(['amount' => '0.10']);
        Payment::factory()->for($partiallyDeposited)->create(['amount' => '0.20']);
        Payment::factory()->for($partiallyDeposited)->create(['type' => PaymentType::Refund, 'amount' => '500.00']);

        $fullyDeposited = $this->authorizedRequisition('800.00', RequisitionStatus::AdvanceReceived);
        Payment::factory()->for($fullyDeposited)->create(['amount' => '800.00']);
        $alreadyReported = $this->authorizedRequisition('900.00');
        $this->report($alreadyReported, '900.00', ExpenseReportStatus::Approved);
        $this->authorizedRequisition('700.00', RequisitionStatus::Submitted);
        $this->authorizedRequisition('600.00', RequisitionStatus::Closed);

        $deposits = $this->actingAs($this->manager)
            ->get(route('balances.index'))
            ->inertiaProps('pendingDeposits');

        $this->assertEqualsCanonicalizing(
            [$withoutDeposit->id, $partiallyDeposited->id],
            array_column($deposits, 'id'),
        );

        $isDeductibleById = array_column($deposits, 'is_deductible', 'id');
        $this->assertTrue($isDeductibleById[$withoutDeposit->id]);
        $this->assertFalse($isDeductibleById[$partiallyDeposited->id]);

        $missingById = array_column($deposits, 'missing_amount', 'id');
        $this->assertSame('1500.50', $missingById[$withoutDeposit->id]);
        $this->assertSame('1999.70', $missingById[$partiallyDeposited->id]);
        $this->assertSame('0.30', array_column($deposits, 'deposited_amount', 'id')[$partiallyDeposited->id]);
    }

    #[TestWith(['1500.00', '1200.55', '299.45', '0.00', '299.45'])]
    #[TestWith(['1000.00', '1250.10', '-250.10', '250.10', '0.00'])]
    #[TestWith(['1000.00', '1000.00', '0.00', '0.00', '0.00'])]
    public function test_shows_the_pending_balance_of_each_requisition_ready_to_settle(
        string $advance,
        string $expenses,
        string $pendingBalance,
        string $toReimburse,
        string $toRecover,
    ): void {
        $requisition = $this->readyRequisition($advance, $expenses);
        $requisition->update(['is_deductible' => false]);

        $this->actingAs($this->manager)
            ->get(route('balances.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('pendingSettlements', 1)
                ->where('pendingSettlements.0.id', $requisition->id)
                ->where('pendingSettlements.0.is_deductible', false)
                ->where('pendingSettlements.0.advances', $advance)
                ->where('pendingSettlements.0.approved_expenses', $expenses)
                ->where('pendingSettlements.0.pending_balance', $pendingBalance)
                ->where('summary.to_reimburse', $toReimburse)
                ->where('summary.to_recover', $toRecover));
    }

    public function test_tells_which_refunds_still_have_to_be_checked(): void
    {
        $registered = $this->readyRequisition('1500.00', '1200.00');
        Payment::factory()->for($registered)->create(['type' => PaymentType::Refund, 'amount' => '300.00']);
        $rejected = $this->readyRequisition('1500.00', '1100.00');
        Payment::factory()->for($rejected)->create(['type' => PaymentType::Refund, 'amount' => '400.00'])->approvals()->create([
            'approver_id' => $this->manager->id,
            'stage' => ApprovalStage::Refund,
            'decision' => ApprovalDecision::Rejected,
            'decided_at' => now(),
        ]);

        $response = $this->actingAs($this->manager)->get(route('balances.index'));

        $settlements = collect($response->inertiaProps('pendingSettlements'))->keyBy('id');
        $this->assertSame('300.00', $settlements[$registered->id]['refund_to_review']);
        $this->assertSame('0.00', $settlements[$registered->id]['pending_balance']);
        $this->assertNull($settlements[$rejected->id]['refund_to_review']);
        $this->assertSame('400.00', $settlements[$rejected->id]['pending_balance']);
        $this->assertSame('400.00', $response->inertiaProps('summary.to_recover'));
    }

    public function test_leaves_out_requisitions_that_cannot_be_settled_by_the_manager(): void
    {
        $ready = $this->readyRequisition('1000.00', '900.00');
        $this->report($this->readyRequisition('1000.00', '900.00'), '50.00', ExpenseReportStatus::Draft);
        $this->report($this->readyRequisition('1000.00', '900.00'), '50.00', ExpenseReportStatus::Submitted);

        $onlyRejected = $this->authorizedRequisition('500.00');
        $this->report($onlyRejected, '500.00', ExpenseReportStatus::Rejected);

        $closed = $this->readyRequisition('1000.00', '1000.00');
        $closed->update(['status' => RequisitionStatus::Closed]);

        $managersOwn = $this->readyRequisition('1000.00', '900.00');
        $managersOwn->update(['requester_id' => $this->manager->id]);

        $settlements = $this->actingAs($this->manager)
            ->get(route('balances.index'))
            ->inertiaProps('pendingSettlements');

        $this->assertSame([$ready->id], array_column($settlements, 'id'));
    }

    public function test_the_summary_adds_every_group_with_exact_decimals(): void
    {
        $this->authorizedRequisition('0.10');
        $this->authorizedRequisition('0.20');
        $this->readyRequisition('1000.00', '999.90');
        $this->readyRequisition('1000.00', '999.85');
        $this->readyRequisition('1000.00', '1000.33');
        $this->readyRequisition('1000.00', '1000.01');

        $this->actingAs($this->manager)
            ->get(route('balances.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.to_deposit', '0.30')
                ->where('summary.to_recover', '0.25')
                ->where('summary.to_reimburse', '0.34'));
    }

    public function test_the_ready_for_settlement_scope_agrees_with_the_settlement_blocker(): void
    {
        $this->readyRequisition('1000.00', '1000.00');
        $this->readyRequisition(null, '300.00');
        $this->report($this->readyRequisition('1000.00', '800.00'), '50.00', ExpenseReportStatus::Rejected);
        $this->report($this->readyRequisition('1000.00', '800.00'), '50.00', ExpenseReportStatus::Draft);
        $this->report($this->readyRequisition('1000.00', '800.00'), '50.00', ExpenseReportStatus::Submitted);
        $this->report($this->authorizedRequisition('500.00'), '500.00', ExpenseReportStatus::Rejected);
        $this->authorizedRequisition('500.00');
        $this->readyRequisition('1000.00', '1000.00')->update(['status' => RequisitionStatus::Closed]);
        $this->readyRequisition('1000.00', '1000.00')->update(['status' => RequisitionStatus::Submitted]);

        $expected = Requisition::all()
            ->filter(fn (Requisition $requisition): bool => $requisition->settlementBlocker() === null)
            ->modelKeys();

        $this->assertCount(3, $expected);
        $this->assertEqualsCanonicalizing($expected, Requisition::query()->readyForSettlement()->pluck('id')->all());
    }

    private function authorizedRequisition(
        string $approvedAmount,
        RequisitionStatus $status = RequisitionStatus::Approved,
    ): Requisition {
        return Requisition::factory()
            ->for(User::factory()->create()->assignRole(Role::Requester), 'requester')
            ->create(['status' => $status, 'approved_amount' => $approvedAmount]);
    }

    private function readyRequisition(?string $advance, string $expenses): Requisition
    {
        $requisition = $this->authorizedRequisition(
            $advance ?? '0.00',
            $advance === null ? RequisitionStatus::Approved : RequisitionStatus::AdvanceReceived,
        );

        if ($advance !== null) {
            Payment::factory()->for($requisition)->create(['amount' => $advance]);
        }

        $this->report($requisition, $expenses, ExpenseReportStatus::Approved);

        return $requisition;
    }

    private function report(Requisition $requisition, string $amount, ExpenseReportStatus $status): void
    {
        $report = ExpenseReport::factory()->for($requisition)->create([
            'status' => $status,
            'sequence' => $requisition->expenseReports()->count() + 1,
        ]);

        Expense::factory()->for($report)->create(['total_amount' => $amount]);
    }
}
