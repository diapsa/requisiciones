<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\ExpenseReportStatus;
use App\Enums\ReceiptType;
use App\Enums\RequisitionStatus;
use App\Enums\Role;
use App\Models\Expense;
use App\Models\ExpenseReport;
use App\Models\ExpenseType;
use App\Models\Payment;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ExpenseReportControllerTest extends TestCase
{
    use RefreshDatabase;

    private const string Uuid = '6F9619FF-8B86-D011-B42D-00C04FC964FF';

    private User $requester;

    private Requisition $requisition;

    private ExpenseType $meals;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->requester = User::factory()->create()->assignRole(Role::Requester);
        $this->requisition = Requisition::factory()->for($this->requester, 'requester')->create([
            'status' => RequisitionStatus::AdvanceReceived,
            'approved_amount' => '2040.00',
        ]);
        $this->meals = ExpenseType::factory()->create(['name' => 'Comida', 'sort_order' => 1]);
    }

    public function test_the_expense_reports_index_shows_25_per_page_with_the_total(): void
    {
        ExpenseReport::factory()->count(26)->create();

        $this->actingAs(User::factory()->create()->assignRole(Role::Manager))->get('/expense-reports')
            ->assertInertia(fn (Assert $page) => $page
                ->has('expenseReports.data', 25)
                ->where('expenseReports.from', 1)
                ->where('expenseReports.to', 25)
                ->where('expenseReports.total', 26)
            );
    }

    public function test_the_expense_reports_index_lists_only_reports_the_user_can_view(): void
    {
        $ownReport = ExpenseReport::factory()->for($this->requisition)->create();
        Expense::factory()->for($ownReport)->create(['total_amount' => '80.00']);
        $otherReport = ExpenseReport::factory()->create();
        $otherReport->requisition()->firstOrFail()->delete();

        $visibleToReviewer = ExpenseReport::factory()->create();

        $this->actingAs($this->requester)->get('/expense-reports')
            ->assertInertia(fn (Assert $page) => $page
                ->component('expense-reports/index')
                ->has('expenseReports.data', 1)
                ->where('expenseReports.data.0.id', $ownReport->id)
                ->where('expenseReports.data.0.requisition_number', $this->requisition->number)
                ->where('expenseReports.data.0.total', '80.00'));

        $reviewer = User::factory()->create()->assignRole(Role::Coordinator);
        $this->actingAs($reviewer)->get(route('expense-reports.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('expenseReports.data', 2)
                ->where('expenseReports.data.0.id', $visibleToReviewer->id)
                ->where('expenseReports.data.1.id', $ownReport->id));
    }

    public function test_the_requester_opens_a_report_for_an_authorized_requisition_one_draft_at_a_time(): void
    {
        $this->actingAs($this->requester)
            ->post(route('requisitions.expense-reports.store', $this->requisition))
            ->assertRedirect(route('expense-reports.show', $this->requisition->expenseReports()->sole()));

        $this->assertSame(1, $this->requisition->expenseReports()->sole()->sequence);

        $this->actingAs($this->requester)
            ->post(route('requisitions.expense-reports.store', $this->requisition))
            ->assertForbidden();

        $this->requisition->expenseReports()->update(['status' => ExpenseReportStatus::Submitted]);

        $this->actingAs($this->requester)
            ->post(route('requisitions.expense-reports.store', $this->requisition))
            ->assertRedirect();

        $this->assertSame([1, 2], $this->requisition->expenseReports()->orderBy('sequence')->pluck('sequence')->all());
    }

    public function test_nobody_reports_expenses_of_a_requisition_that_is_not_authorized_or_is_someone_elses(): void
    {
        $sent = Requisition::factory()->for($this->requester, 'requester')->create(['status' => RequisitionStatus::Submitted]);

        $this->actingAs($this->requester)
            ->post(route('requisitions.expense-reports.store', $sent))
            ->assertForbidden();

        foreach ([Role::Requester, Role::Admin] as $role) {
            $this->actingAs(User::factory()->create()->assignRole($role))
                ->post(route('requisitions.expense-reports.store', $this->requisition))
                ->assertForbidden();
        }

        $this->assertDatabaseCount('expense_reports', 0);
    }

    public function test_shows_the_expenses_and_the_budget_against_what_was_reported(): void
    {
        RequisitionItem::factory()->for($this->requisition)->create(['expense_type_id' => $this->meals->id, 'amount' => '2040.00']);
        Payment::factory()->for($this->requisition)->create(['amount' => '2040.00']);
        $report = ExpenseReport::factory()->for($this->requisition)->create();
        Expense::factory()->for($report)->create(['expense_type_id' => $this->meals->id, 'total_amount' => '1500.00', 'tax_amount' => '0.00', 'subtotal' => '1500.00']);
        $rejected = ExpenseReport::factory()->for($this->requisition)->create(['sequence' => 2, 'status' => ExpenseReportStatus::Rejected]);
        Expense::factory()->for($rejected)->create(['expense_type_id' => $this->meals->id, 'total_amount' => '999.00']);

        $this->actingAs($this->requester)
            ->get(route('expense-reports.show', $report))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('expense-reports/show')
                ->where('requisition.is_deductible', true)
                ->where('expenseReport.total', '1500.00')
                ->where('expenses.0.expense_type', 'Comida')
                ->where('budget.rows', [[
                    'expense_type_id' => $this->meals->id,
                    'expense_type' => 'Comida',
                    'budgeted' => '2040.00',
                    'spent' => '1500.00',
                    'available' => '540.00',
                ]])
                ->where('budget.deposited', '2040.00')
                ->where('budget.balance', '540.00')
                ->where('can.update', true)
                ->has('expenseForm.receiptTypes', 3)
            );

        $this->actingAs(User::factory()->create()->assignRole(Role::Coordinator))
            ->get(route('expense-reports.show', $report))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('can.update', false)->where('expenseForm', null));
    }

    public function test_adds_an_invoice_with_its_receipt_and_xml(): void
    {
        Storage::fake('local');
        $report = ExpenseReport::factory()->for($this->requisition)->create();

        $this->actingAs($this->requester)
            ->post(route('expense-reports.expenses.store', $report), $this->invoicePayload([
                'cfdi_uuid' => strtolower(self::Uuid),
                'issuer_rfc' => 'xaxx010101000',
                'xml' => UploadedFile::fake()->createWithContent('factura.xml', '<cfdi:Comprobante/>'),
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('expense-reports.show', $report))
            ->assertInertiaFlash('toast.message', 'Gasto agregado.');

        $expense = $report->expenses()->sole();
        $this->assertSame(ReceiptType::CfdiInvoice, $expense->receipt_type);
        $this->assertSame(self::Uuid, $expense->cfdi_uuid);
        $this->assertSame('XAXX010101000', $expense->issuer_rfc);
        $this->assertSame(['348.00', '48.00', '300.00'], [$expense->total_amount, $expense->tax_amount, $expense->subtotal]);
        $this->assertSame(1, $expense->line_number);
        $this->assertNull($expense->justification);
        $this->assertNotNull($expense->receipt_path);
        $this->assertNotNull($expense->xml_path);
        Storage::disk('local')->assertExists([$expense->receipt_path, $expense->xml_path]);
    }

    public function test_an_invoice_cannot_be_reported_twice(): void
    {
        Storage::fake('local');
        $previousReport = ExpenseReport::factory()->for($this->requisition)->create(['status' => ExpenseReportStatus::Submitted]);
        Expense::factory()->for($previousReport)->create(['receipt_type' => ReceiptType::CfdiInvoice, 'cfdi_uuid' => self::Uuid]);
        $report = ExpenseReport::factory()->for($this->requisition)->create(['sequence' => 2]);

        $this->actingAs($this->requester)
            ->post(route('expense-reports.expenses.store', $report), $this->invoicePayload(['cfdi_uuid' => self::Uuid]))
            ->assertSessionHasErrors(['cfdi_uuid' => 'Esta factura ya se comprobó antes.']);

        $this->assertSame(0, $report->expenses()->count());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidExpenses')]
    public function test_rejects_invalid_expenses(array $overrides, string $field, string $message): void
    {
        Storage::fake('local');
        $this->travelTo('2026-11-27 10:00:00');
        $report = ExpenseReport::factory()->for($this->requisition)->create();

        $this->actingAs($this->requester)
            ->post(route('expense-reports.expenses.store', $report), $this->invoicePayload($overrides))
            ->assertSessionHasErrors([$field => $message]);

        $this->assertSame(0, $report->expenses()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidExpenses(): array
    {
        return [
            'invoice without UUID' => [['cfdi_uuid' => null], 'cfdi_uuid', 'Escribe el folio fiscal (UUID) de la factura o sube su XML.'],
            'malformed UUID' => [['cfdi_uuid' => '12345'], 'cfdi_uuid', 'El folio fiscal debe tener el formato 6F9619FF-8B86-D011-B42D-00C04FC964FF.'],
            'invoice without RFC' => [['issuer_rfc' => null], 'issuer_rfc', 'Escribe el RFC de quien emitió la factura.'],
            'ticket without justification' => [['receipt_type' => 'non_fiscal_receipt'], 'justification', 'Explica por qué no hay factura.'],
            'invoice without its file' => [['receipt' => null], 'receipt', 'Adjunta la foto o el PDF del comprobante.'],
            'IVA over the total' => [['tax_amount' => '400'], 'tax_amount', 'El IVA no puede ser mayor que el total.'],
            'expense in the future' => [['incurred_on' => '2026-11-28'], 'incurred_on', 'La fecha no puede ser posterior a hoy.'],
        ];
    }

    public function test_an_invoice_within_the_cap_per_person_needs_no_reason(): void
    {
        Storage::fake('local');
        $this->meals->update(['cap_per_person' => '170.00']);
        $report = ExpenseReport::factory()->for($this->requisition)->create();

        $this->actingAs($this->requester)
            ->post(route('expense-reports.expenses.store', $report), $this->invoicePayload([
                'people_count' => '3',
                'total_amount' => '510.00',
                'justification' => 'No hace falta.',
            ]))
            ->assertSessionHasNoErrors();

        $expense = $report->expenses()->sole();
        $this->assertSame(3, $expense->people_count);
        $this->assertNull($expense->justification);
    }

    public function test_an_invoice_over_the_cap_per_person_needs_a_reason(): void
    {
        Storage::fake('local');
        $this->meals->update(['cap_per_person' => '170.00']);
        $report = ExpenseReport::factory()->for($this->requisition)->create();
        $overTheCap = $this->invoicePayload(['people_count' => '2', 'total_amount' => '340.01']);

        $this->actingAs($this->requester)
            ->post(route('expense-reports.expenses.store', $report), $overTheCap)
            ->assertSessionHasErrors(['justification' => 'Pasa del tope de $170.00 por persona; explica por qué.']);

        $this->actingAs($this->requester)
            ->post(route('expense-reports.expenses.store', $report), $this->invoicePayload(['total_amount' => '170.00']))
            ->assertSessionHasErrors(['people_count' => 'Escribe para cuántas personas fue.']);

        $this->actingAs($this->requester)
            ->post(route('expense-reports.expenses.store', $report), [...$overTheCap, 'justification' => 'Cena con el cliente.'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Cena con el cliente.', $report->expenses()->sole()->justification);
    }

    public function test_an_expense_without_receipt_needs_only_a_reason(): void
    {
        $report = ExpenseReport::factory()->for($this->requisition)->create();

        $this->actingAs($this->requester)
            ->post(route('expense-reports.expenses.store', $report), [
                'expense_type_id' => $this->meals->id,
                'receipt_type' => 'no_receipt',
                'incurred_on' => now()->toDateString(),
                'vendor_name' => 'Puesto de tacos',
                'total_amount' => '80',
                'justification' => 'No dan ticket.',
            ])
            ->assertSessionHasNoErrors();

        $expense = $report->expenses()->sole();
        $this->assertSame(['80.00', '0.00', '80.00'], [$expense->total_amount, $expense->tax_amount, $expense->subtotal]);
        $this->assertNull($expense->receipt_path);
    }

    public function test_editing_keeps_the_receipt_unless_there_is_no_longer_one(): void
    {
        Storage::fake('local');
        $report = ExpenseReport::factory()->for($this->requisition)->create();
        $receiptPath = UploadedFile::fake()->image('ticket.jpg')->store("expenses/{$report->id}", 'local');
        $expense = Expense::factory()->for($report)->create(['receipt_path' => $receiptPath]);
        $payload = [
            'expense_type_id' => $this->meals->id,
            'receipt_type' => 'non_fiscal_receipt',
            'incurred_on' => now()->toDateString(),
            'vendor_name' => 'Cafetería',
            'total_amount' => '120',
            'justification' => 'Solo dan ticket.',
        ];

        $this->actingAs($this->requester)
            ->put(route('expense-reports.expenses.update', [$report, $expense]), $payload)
            ->assertSessionHasNoErrors();

        $this->assertSame($receiptPath, $expense->refresh()->receipt_path);
        $this->assertSame('120.00', $expense->total_amount);

        $this->actingAs($this->requester)
            ->put(route('expense-reports.expenses.update', [$report, $expense]), [...$payload, 'receipt_type' => 'no_receipt'])
            ->assertSessionHasNoErrors();

        $this->assertNull($expense->refresh()->receipt_path);
        Storage::disk('local')->assertMissing($receiptPath);
    }

    public function test_removing_an_expense_deletes_its_files(): void
    {
        Storage::fake('local');
        $report = ExpenseReport::factory()->for($this->requisition)->create();
        $receiptPath = UploadedFile::fake()->image('ticket.jpg')->store("expenses/{$report->id}", 'local');
        $expense = Expense::factory()->for($report)->create(['receipt_path' => $receiptPath]);

        $this->actingAs($this->requester)
            ->delete(route('expense-reports.expenses.destroy', [$report, $expense]))
            ->assertRedirect(route('expense-reports.show', $report));

        $this->assertModelMissing($expense);
        Storage::disk('local')->assertMissing($receiptPath);
    }

    public function test_sending_needs_an_expense_and_then_the_report_can_no_longer_change(): void
    {
        $report = ExpenseReport::factory()->for($this->requisition)->create();

        $this->actingAs($this->requester)
            ->post(route('expense-reports.submission.store', $report))
            ->assertSessionHasErrors(['expenseReport' => 'Agrega al menos un gasto antes de enviarla.']);

        Expense::factory()->for($report)->create();

        $this->actingAs($this->requester)
            ->post(route('expense-reports.submission.store', $report))
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Se envió la comprobación 1 a revisión.');

        $this->assertSame(ExpenseReportStatus::Submitted, $report->refresh()->status);
        $this->assertNotNull($report->submitted_at);

        $this->actingAs($this->requester)
            ->post(route('expense-reports.expenses.store', $report), $this->invoicePayload())
            ->assertForbidden();
    }

    public function test_a_report_requires_both_approval_stages(): void
    {
        $coordinator = User::factory()->create()->assignRole(Role::Coordinator);
        $manager = User::factory()->create()->assignRole(Role::Manager);
        $admin = User::factory()->create()->assignRole(Role::Admin);
        $report = ExpenseReport::factory()->for($this->requisition)->create();
        Expense::factory()->for($report)->create();

        $this->actingAs($this->requester)
            ->post(route('expense-reports.submission.store', $report))
            ->assertSessionHasNoErrors();

        $url = route('expense-reports.decision.store', $report);
        $firstApproval = ['stage' => 'coordinator', 'decision' => 'approved'];

        $this->actingAs($manager)->post($url, $firstApproval)->assertForbidden();
        $this->actingAs($coordinator)->post($url, $firstApproval)->assertSessionHasNoErrors();

        $this->assertSame(ExpenseReportStatus::Submitted, $report->refresh()->status);
        $this->assertSame(1, $report->approvals()->count());

        $this->actingAs($admin)->post($url, $firstApproval)->assertSessionHasErrors('decision');
        $this->assertSame(1, $report->approvals()->count());

        $this->actingAs($manager)->post($url, [
            'stage' => 'manager',
            'decision' => 'approved',
        ])->assertSessionHasNoErrors();

        $this->assertSame(ExpenseReportStatus::Approved, $report->refresh()->status);
        $this->assertSame(2, $report->approvals()->count());
    }

    public function test_rejection_requires_a_reason_and_appears_in_the_history(): void
    {
        $coordinator = User::factory()->create(['name' => 'Coordinación'])->assignRole(Role::Coordinator);
        $report = ExpenseReport::factory()->for($this->requisition)->create(['status' => ExpenseReportStatus::Submitted]);
        $url = route('expense-reports.decision.store', $report);
        $payload = ['stage' => 'coordinator', 'decision' => 'rejected'];

        $this->actingAs($coordinator)->post($url, $payload)->assertSessionHasErrors('comments');
        $this->assertDatabaseCount('approvals', 0);

        $this->get(route('expense-reports.show', $report))
            ->assertInertia(fn (Assert $page) => $page
                ->where('pendingApproval.value', 'coordinator')
                ->where('can.decide', true));

        $this->post($url, $payload + ['comments' => 'El comprobante no corresponde al viaje.'])
            ->assertSessionHasNoErrors();

        $this->assertSame(ExpenseReportStatus::Rejected, $report->refresh()->status);

        $this->actingAs($this->requester)->get(route('expense-reports.show', $report))
            ->assertInertia(fn (Assert $page) => $page
                ->where('pendingApproval', null)
                ->where('can.decide', false)
                ->where('approvals.0.approver', $coordinator->name)
                ->where('approvals.0.decision', 'rejected')
                ->where('approvals.0.comments', 'El comprobante no corresponde al viaje.'));
    }

    public function test_an_administrator_cannot_review_their_own_report_or_change_a_submitted_report(): void
    {
        $admin = User::factory()->create()->assignRole(Role::Admin);
        $requisition = Requisition::factory()->for($admin, 'requester')->create();
        $report = ExpenseReport::factory()->for($requisition)->create(['status' => ExpenseReportStatus::Submitted]);
        $expense = Expense::factory()->for($report)->create();

        $this->actingAs($admin)->post(route('expense-reports.decision.store', $report), [
            'stage' => 'coordinator',
            'decision' => 'approved',
        ])->assertForbidden();

        $this->patch(route('expense-reports.expenses.update', [$report, $expense]))->assertForbidden();
        $this->delete(route('expense-reports.expenses.destroy', [$report, $expense]))->assertForbidden();
        $this->delete(route('expense-reports.destroy', $report))->assertForbidden();
        $this->assertModelExists($expense);
        $this->assertDatabaseCount('approvals', 0);
    }

    public function test_deleting_a_draft_frees_its_invoices_to_be_reported_again(): void
    {
        $report = ExpenseReport::factory()->for($this->requisition)->create();
        Expense::factory()->for($report)->create(['receipt_type' => ReceiptType::CfdiInvoice, 'cfdi_uuid' => self::Uuid]);

        $this->actingAs($this->requester)
            ->delete(route('expense-reports.destroy', $report))
            ->assertRedirect(route('requisitions.show', $this->requisition));

        $this->assertSoftDeleted($report);
        $this->assertDatabaseMissing('expenses', ['cfdi_uuid' => self::Uuid]);
    }

    public function test_whoever_can_see_the_requisition_opens_the_files_of_its_expenses(): void
    {
        Storage::fake('local');
        $report = ExpenseReport::factory()->for($this->requisition)->create();
        $expense = Expense::factory()->for($report)->create([
            'receipt_path' => UploadedFile::fake()->create('ticket.pdf', 50, 'application/pdf')->store("expenses/{$report->id}", 'local'),
        ]);
        $otherExpense = Expense::factory()->create(['receipt_path' => 'expenses/0/otro.pdf']);
        Storage::disk('local')->put('expenses/0/otro.pdf', 'PDF');

        $this->actingAs($this->requester)
            ->get(route('expense-reports.expenses.file', [$report, $expense, 'receipt']))
            ->assertOk()
            ->assertHeader('content-disposition', 'inline; filename=comprobante-1-1.pdf');

        $this->actingAs($this->requester)
            ->head(route('expense-reports.expenses.file', [$report, $expense, 'receipt']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($this->requester)
            ->get(route('expense-reports.expenses.file', [$report, $expense, 'xml']))
            ->assertNotFound();

        $this->actingAs($this->requester)
            ->get(route('expense-reports.expenses.file', [$report, $otherExpense, 'receipt']))
            ->assertNotFound();

        $this->actingAs(User::factory()->create()->assignRole(Role::Requester))
            ->get(route('expense-reports.expenses.file', [$report, $expense, 'receipt']))
            ->assertForbidden();
    }

    /**
     * A restaurant invoice of $348.00 with $48.00 of IVA and its PDF.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function invoicePayload(array $overrides = []): array
    {
        return array_filter([
            'expense_type_id' => $this->meals->id,
            'receipt_type' => 'cfdi_invoice',
            'incurred_on' => now()->toDateString(),
            'vendor_name' => 'Restaurante La Mesa',
            'total_amount' => '348.00',
            'tax_amount' => '48.00',
            'invoice_number' => 'A-1520',
            'cfdi_uuid' => self::Uuid,
            'issuer_rfc' => 'XAXX010101000',
            'receipt' => UploadedFile::fake()->create('factura.pdf', 80, 'application/pdf'),
            ...$overrides,
        ], fn (mixed $value): bool => $value !== null);
    }
}
