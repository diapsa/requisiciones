<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\ExpenseReportStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\RequisitionStatus;
use App\Enums\Role;
use App\Models\Expense;
use App\Models\ExpenseReport;
use App\Models\Payment;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RequisitionSettlementControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->manager = User::factory()->create()->assignRole(Role::Manager);
    }

    public function test_closes_a_balanced_requisition_without_creating_a_payment(): void
    {
        $requisition = $this->eligibleRequisition('1000.00', '1000.00');

        $this->actingAs($this->manager)
            ->post(route('requisitions.settlement.store', $requisition), ['expected_balance' => '0.00'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('requisitions.show', $requisition));

        $this->assertSame(RequisitionStatus::Closed, $requisition->refresh()->status);
        $this->assertSame($this->manager->id, $requisition->closed_by);
        $this->assertNotNull($requisition->closed_at);
        $this->assertSame(1, $requisition->payments()->count());

        $this->post(route('requisitions.settlement.store', $requisition), ['expected_balance' => '0.00'])
            ->assertSessionHasErrors('settlement');
        $this->assertSame(1, $requisition->payments()->count());
    }

    #[TestWith(['1500.00', '1200.00', '300.00', PaymentType::Refund, PaymentMethod::Cash])]
    #[TestWith(['1500.00', '1200.00', '300.00', PaymentType::PayrollDeduction, PaymentMethod::Payroll])]
    #[TestWith(['1000.00', '1250.00', '-250.00', PaymentType::Reimbursement, PaymentMethod::Transfer])]
    #[TestWith([null, '250.00', '-250.00', PaymentType::Reimbursement, PaymentMethod::Cash])]
    public function test_records_exactly_the_pending_movement(
        ?string $advance,
        string $expenses,
        string $balance,
        PaymentType $type,
        PaymentMethod $method,
    ): void {
        Storage::fake('local');
        $requisition = $this->eligibleRequisition($advance, $expenses);
        $payload = [
            'expected_balance' => $balance,
            'type' => $type->value,
            'paid_on' => today()->toDateString(),
        ];

        if ($method !== PaymentMethod::Payroll) {
            $payload['payment_method'] = $method->value;
        }

        if ($method->needsProof()) {
            $payload['proof'] = UploadedFile::fake()->create('comprobante.pdf', 5, 'application/pdf');
        }

        $this->actingAs($this->manager)
            ->post(route('requisitions.settlement.store', $requisition), $payload)
            ->assertSessionHasNoErrors();

        $payment = $requisition->payments()->where('type', $type)->sole();
        $this->assertSame(ltrim($balance, '-'), $payment->amount);
        $this->assertSame($method, $payment->payment_method);
        $this->assertSame(RequisitionStatus::Closed, $requisition->refresh()->status);

        if ($method->needsProof()) {
            $this->assertNotNull($payment->proof_path);
            Storage::disk('local')->assertExists($payment->proof_path);
            $this->get(route('requisitions.deposits.proof', [$requisition, $payment]))->assertOk();
        }

        $this->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->where('settlement.pending_balance', '0.00')
                ->where('settlement.closed_by', $this->manager->name)
                ->where('settlement.payments.0.amount', $payment->amount)
                ->where('can.closeSettlement', false));
    }

    public function test_excludes_rejected_expenses_and_applies_an_earlier_refund_to_the_pending_balance(): void
    {
        $requisition = $this->eligibleRequisition('1500.00', '1200.00');
        $this->report($requisition, '800.00', ExpenseReportStatus::Rejected, 2);
        Payment::factory()->for($requisition)->create(['type' => PaymentType::Refund, 'amount' => '100.00']);

        $this->actingAs($this->manager)->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->where('settlement.approved_expenses', '1200.00')
                ->where('settlement.balance', '300.00')
                ->where('settlement.pending_balance', '200.00')
                ->where('can.closeSettlement', true));
    }

    #[TestWith([ExpenseReportStatus::Draft])]
    #[TestWith([ExpenseReportStatus::Submitted])]
    public function test_open_reports_block_closing(ExpenseReportStatus $status): void
    {
        $requisition = $this->eligibleRequisition('1000.00', '1000.00');
        $this->report($requisition, '5.00', $status, 2);

        $this->actingAs($this->manager)->post(route('requisitions.settlement.store', $requisition), [
            'expected_balance' => '0.00',
        ])->assertSessionHasErrors('settlement');

        $this->assertSame(RequisitionStatus::AdvanceReceived, $requisition->refresh()->status);
        $this->assertSame(1, $requisition->payments()->count());
    }

    public function test_rejects_a_stale_balance_a_wrong_movement_and_a_missing_proof(): void
    {
        Storage::fake('local');
        $requisition = $this->eligibleRequisition('1500.00', '1200.00');
        $url = route('requisitions.settlement.store', $requisition);
        $payload = ['type' => 'refund', 'paid_on' => today()->toDateString(), 'payment_method' => 'cash'];

        $this->actingAs($this->manager)->post($url, $payload + ['expected_balance' => '200.00'])
            ->assertSessionHasErrors('expected_balance');
        $this->post($url, ['expected_balance' => '300.00', 'type' => 'reimbursement'] + $payload)
            ->assertSessionHasErrors('type');
        $this->post($url, ['expected_balance' => '300.00', 'payment_method' => 'transfer'] + $payload)
            ->assertSessionHasErrors('proof');

        $this->assertSame(1, $requisition->payments()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_only_authorized_reviewers_may_close_someone_elses_requisition(): void
    {
        $requisition = $this->eligibleRequisition('1000.00', '1000.00');
        $requester = $requisition->requester()->firstOrFail();
        $coordinator = User::factory()->create()->assignRole(Role::Coordinator);

        foreach ([$requester, $coordinator] as $user) {
            $this->actingAs($user)->post(route('requisitions.settlement.store', $requisition), [
                'expected_balance' => '0.00',
            ])->assertForbidden();
        }

        $this->actingAs($requester->assignRole(Role::Admin))
            ->post(route('requisitions.settlement.store', $requisition), ['expected_balance' => '0.00'])
            ->assertForbidden();
    }

    public function test_closed_requisitions_reject_new_advances_reports_and_item_changes(): void
    {
        $requisition = $this->eligibleRequisition('1000.00', '1000.00');
        $item = RequisitionItem::factory()->for($requisition)->create();
        $admin = User::factory()->create()->assignRole(Role::Admin);

        $this->actingAs($admin)
            ->post(route('requisitions.settlement.store', $requisition), ['expected_balance' => '0.00'])
            ->assertSessionHasNoErrors();

        $this->actingAs($requisition->requester);
        $this->post(route('requisitions.deposits.store', $requisition), [
            'paid_on' => today()->toDateString(),
            'amount' => '100.00',
            'payment_method' => 'transfer',
        ])->assertForbidden();

        $this->post(route('requisitions.expense-reports.store', $requisition))
            ->assertSessionHasErrors(['requisition' => 'Esta requisición ya está cerrada.']);
        $this->delete(route('requisitions.items.destroy', [$requisition, $item]))->assertForbidden();
        $this->delete(route('requisitions.destroy', $requisition))->assertForbidden();

        $this->assertSame(1, $requisition->payments()->count());
        $this->assertSame(1, $requisition->expenseReports()->count());
        $this->assertModelExists($item);
    }

    private function eligibleRequisition(?string $advance, string $expenses): Requisition
    {
        $requester = User::factory()->create()->assignRole(Role::Requester);
        $requisition = Requisition::factory()->for($requester, 'requester')->create([
            'status' => $advance === null ? RequisitionStatus::Approved : RequisitionStatus::AdvanceReceived,
        ]);

        if ($advance !== null) {
            Payment::factory()->for($requisition)->create(['amount' => $advance]);
        }

        $this->report($requisition, $expenses, ExpenseReportStatus::Approved, 1);

        return $requisition;
    }

    private function report(Requisition $requisition, string $amount, ExpenseReportStatus $status, int $sequence): void
    {
        $report = ExpenseReport::factory()->for($requisition)->create([
            'status' => $status,
            'sequence' => $sequence,
        ]);

        Expense::factory()->for($report)->create(['total_amount' => $amount]);
    }
}
