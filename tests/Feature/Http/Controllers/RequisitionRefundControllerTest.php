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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RequisitionRefundControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $requester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');
        $this->requester = User::factory()->create()->assignRole(Role::Requester);
    }

    public function test_the_requester_registers_the_whole_leftover_with_its_proof_and_the_manager_closes(): void
    {
        $requisition = $this->requisition(advance: '1500.00', expenses: '1200.00');

        $this->actingAs($this->requester)
            ->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->where('can.registerRefund', true)
                ->where('refundMethods.1.value', 'cash'));

        $this->post(route('requisitions.refunds.store', $requisition), $this->payload())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('requisitions.show', $requisition));

        $refund = $requisition->payments()->where('type', PaymentType::Refund)->sole();
        $this->assertSame('300.00', $refund->amount);
        $this->assertSame('RASTREO-1', $refund->reference);
        $this->assertNotNull($refund->proof_path);
        Storage::disk('local')->assertExists($refund->proof_path);
        $this->assertSame(RequisitionStatus::AdvanceReceived, $requisition->refresh()->status);
        $this->assertDatabaseHas('approvals', [
            'approvable_type' => 'payment',
            'approvable_id' => $refund->id,
            'approver_id' => $this->requester->id,
            'stage' => ApprovalStage::Refund,
            'decision' => ApprovalDecision::Registered,
        ]);

        $manager = User::factory()->create()->assignRole(Role::Manager);
        $this->actingAs($manager)
            ->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->where('settlement.pending_balance', '0.00')
                ->where('settlement.payments.0.is_under_review', true)
                ->where('can.registerRefund', false)
                ->where('can.rejectRefund', true)
                ->where('can.closeSettlement', true));
        $this->get(route('requisitions.deposits.proof', [$requisition, $refund]))->assertOk();

        $this->post(route('requisitions.settlement.store', $requisition), ['expected_balance' => '0.00'])
            ->assertSessionHasNoErrors();

        $this->assertSame(RequisitionStatus::Closed, $requisition->refresh()->status);
        $this->assertSame(1, $requisition->payments()->where('type', PaymentType::Refund)->count());
        $this->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->where('settlement.payments.0.is_under_review', false)
                ->where('can.rejectRefund', false));
    }

    public function test_the_same_leftover_is_not_registered_twice(): void
    {
        $requisition = $this->requisition(advance: '1500.00', expenses: '1200.00');
        $url = route('requisitions.refunds.store', $requisition);

        $this->actingAs($this->requester)->post($url, $this->payload())->assertSessionHasNoErrors();
        $this->post($url, $this->payload())
            ->assertSessionHasErrors(['requisition' => 'No hay sobrante por regresar.']);

        $this->assertSame(1, $requisition->payments()->where('type', PaymentType::Refund)->count());
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_cash_is_the_only_method_without_a_required_proof(): void
    {
        $requisition = $this->requisition(advance: '1500.00', expenses: '1200.00');
        $url = route('requisitions.refunds.store', $requisition);

        foreach (['transfer', 'card'] as $method) {
            $this->actingAs($this->requester)
                ->post($url, ['payment_method' => $method, 'proof' => null] + $this->payload())
                ->assertSessionHasErrors(['proof' => 'Adjunta el comprobante de la devolución.']);
        }

        $this->post($url, ['payment_method' => 'cash', 'proof' => null] + $this->payload())
            ->assertSessionHasNoErrors();

        $this->assertNull($requisition->payments()->where('type', PaymentType::Refund)->sole()->proof_path);
    }

    /** @param array<string, string> $overrides */
    #[TestWith([['paid_on' => '2999-01-01'], 'paid_on', 'La fecha no puede ser posterior a hoy.'])]
    #[TestWith([['payment_method' => 'payroll'], 'payment_method', 'Elige una forma de pago de la lista.'])]
    #[TestWith([['expected_balance' => '200.00'], 'requisition', 'El sobrante cambió. Revisa el importe actualizado antes de registrar la devolución.'])]
    public function test_rejects_invalid_refund_data(array $overrides, string $field, string $message): void
    {
        $requisition = $this->requisition(advance: '1500.00', expenses: '1200.00');

        $this->actingAs($this->requester)
            ->post(route('requisitions.refunds.store', $requisition), $overrides + $this->payload())
            ->assertSessionHasErrors([$field => $message]);

        $this->assertFalse($requisition->payments()->where('type', PaymentType::Refund)->exists());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_rejects_a_proof_that_is_not_a_pdf_or_an_image(): void
    {
        $requisition = $this->requisition(advance: '1500.00', expenses: '1200.00');

        $this->actingAs($this->requester)
            ->post(route('requisitions.refunds.store', $requisition), [
                'proof' => UploadedFile::fake()->create('comprobante.exe', 5, 'application/x-msdownload'),
            ] + $this->payload())
            ->assertSessionHasErrors(['proof' => 'El comprobante debe ser PDF o imagen (JPG, PNG o WEBP).']);
    }

    #[TestWith(['1000.00', '1000.00', '0.00'])]
    #[TestWith(['1000.00', '1250.00', '-250.00'])]
    public function test_there_is_nothing_to_return_without_a_leftover(string $advance, string $expenses, string $balance): void
    {
        $requisition = $this->requisition($advance, $expenses);

        $this->actingAs($this->requester)
            ->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page->where('can.registerRefund', false));

        $this->post(route('requisitions.refunds.store', $requisition), ['expected_balance' => $balance] + $this->payload())
            ->assertSessionHasErrors('requisition');
    }

    public function test_waits_until_every_expense_report_is_resolved(): void
    {
        $requisition = $this->requisition(advance: '1500.00', expenses: '1200.00');
        ExpenseReport::factory()->for($requisition)->create(['status' => ExpenseReportStatus::Submitted, 'sequence' => 2]);

        $this->actingAs($this->requester)
            ->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page->where('can.registerRefund', false));

        $this->post(route('requisitions.refunds.store', $requisition), $this->payload())
            ->assertSessionHasErrors('requisition');
    }

    #[TestWith([Role::Requester])]
    #[TestWith([Role::Manager])]
    #[TestWith([Role::Admin])]
    public function test_nobody_registers_the_refund_of_someone_else(Role $role): void
    {
        $requisition = $this->requisition(advance: '1500.00', expenses: '1200.00');

        $this->actingAs(User::factory()->create()->assignRole($role))
            ->post(route('requisitions.refunds.store', $requisition), $this->payload())
            ->assertForbidden();

        $this->assertFalse($requisition->payments()->where('type', PaymentType::Refund)->exists());
    }

    /** @return array<string, mixed> */
    private function payload(): array
    {
        return [
            'expected_balance' => '300.00',
            'paid_on' => today()->toDateString(),
            'payment_method' => 'transfer',
            'reference' => 'RASTREO-1',
            'proof' => UploadedFile::fake()->image('comprobante.jpg'),
        ];
    }

    private function requisition(string $advance, string $expenses): Requisition
    {
        $requisition = Requisition::factory()->for($this->requester, 'requester')->create([
            'status' => RequisitionStatus::AdvanceReceived,
        ]);
        Payment::factory()->for($requisition)->create(['amount' => $advance]);
        $report = ExpenseReport::factory()->for($requisition)->create(['status' => ExpenseReportStatus::Approved, 'sequence' => 1]);
        Expense::factory()->for($report)->create(['total_amount' => $expenses]);

        return $requisition;
    }
}
