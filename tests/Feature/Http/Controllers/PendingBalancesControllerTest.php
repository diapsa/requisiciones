<?php

namespace Tests\Feature\Http\Controllers;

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
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class PendingBalancesControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->manager = User::factory()->create()->assignRole(Role::Manager);
        $this->travelTo('2026-12-10');
    }

    public function test_lists_every_requisition_not_closed_whose_money_is_out_or_reported(): void
    {
        $deposited = $this->requisition('2026-12-05', '1000.00');
        $reimbursable = $this->requisition('2026-12-05', null, ExpenseReportStatus::Approved, '300.00');
        $reimbursable->update(['is_deductible' => false]);

        $this->requisition('2026-12-05', null);
        $this->requisition('2026-12-05', '1000.00')->update(['status' => RequisitionStatus::Closed]);
        $this->requisition('2026-12-05', null)->update(['status' => RequisitionStatus::Submitted]);

        $requisitions = $this->actingAs($this->manager)
            ->get(route('reports.pending-balances.index'))
            ->assertInertia(fn (Assert $page) => $page->component('reports/pending-balances'))
            ->inertiaProps('requisitions');

        $this->assertEqualsCanonicalizing([$deposited->id, $reimbursable->id], array_column($requisitions, 'id'));
        $this->assertSame('-300.00', array_column($requisitions, 'pending_balance', 'id')[$reimbursable->id]);
        $this->assertTrue(array_column($requisitions, 'is_deductible', 'id')[$deposited->id]);
        $this->assertFalse(array_column($requisitions, 'is_deductible', 'id')[$reimbursable->id]);
    }

    public function test_tells_where_each_requisition_stands_and_whether_its_deadline_passed(): void
    {
        $lateAndUnreported = $this->requisition('2026-11-28', '1000.00');
        $lateButRejected = $this->requisition('2026-11-28', '1000.00', ExpenseReportStatus::Rejected, '1000.00');
        $lateButInReview = $this->requisition('2026-11-28', '1000.00', ExpenseReportStatus::Submitted, '1000.00');
        $ready = $this->requisition('2026-11-28', '1000.00', ExpenseReportStatus::Approved, '900.00');
        $onTime = $this->requisition('2026-12-08', '1000.00');

        $byId = collect(
            $this->actingAs($this->manager)->get(route('reports.pending-balances.index'))->inertiaProps('requisitions'),
        )->keyBy('id');

        $this->assertSame(['not_reported', true, '2026-11-30'], $this->standing($byId[$lateAndUnreported->id]));
        $this->assertSame(['not_reported', true, '2026-11-30'], $this->standing($byId[$lateButRejected->id]));
        $this->assertSame(['in_review', false, '2026-11-30'], $this->standing($byId[$lateButInReview->id]));
        $this->assertSame(['ready', false, '2026-11-30'], $this->standing($byId[$ready->id]));
        $this->assertSame(['not_reported', false, '2026-12-31'], $this->standing($byId[$onTime->id]));
        $this->assertSame('100.00', $byId[$ready->id]['pending_balance']);
    }

    public function test_the_summary_adds_the_unsettled_money_with_exact_decimals(): void
    {
        $this->requisition('2026-11-28', '0.10');
        $this->requisition('2026-12-08', '0.20', ExpenseReportStatus::Submitted, '0.05');
        $this->requisition('2026-12-08', '1000.00', ExpenseReportStatus::Approved, '999.00');

        $this->actingAs($this->manager)
            ->get(route('reports.pending-balances.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary', ['unreported' => '0.30', 'overdue' => 1, 'ready' => 1]));
    }

    public function test_downloads_the_balances_as_an_excel_file(): void
    {
        $requisition = $this->requisition('2026-11-28', '1500.50');

        $response = $this->actingAs($this->manager)
            ->get(route('reports.pending-balances.export'))
            ->assertOk()
            ->assertDownload('saldos-pendientes-2026-12-10.xlsx');

        $this->assertInstanceOf(BinaryFileResponse::class, $response->baseResponse);
        $sheet = IOFactory::load($response->baseResponse->getFile()->getPathname())->getSheetByName('Saldos pendientes');
        $this->assertNotNull($sheet);
        $this->assertSame(
            [['Por comprobar', 'Vencidas', 'Listas para cerrar'], [1500.5, 1.0, 0.0]],
            $sheet->rangeToArray('B7:D8', calculateFormulas: false, formatData: false),
        );

        $row = $sheet->rangeToArray('B11:J11', calculateFormulas: false, formatData: false)[0];
        $this->assertSame([$requisition->number, $requisition->requester?->name, $requisition->project?->name], array_slice($row, 0, 3));
        $this->assertSame(['2026-11-28', '2026-11-30'], [
            Date::excelToDateTimeObject((float) $row[3])->format('Y-m-d'),
            Date::excelToDateTimeObject((float) $row[4])->format('Y-m-d'),
        ]);
        $this->assertSame(['Vencida · sin comprobar', 1500.5, 0.0, 1500.5], array_slice($row, 5));
    }

    /**
     * @param  array{situation: string, is_overdue: bool, due_on: string}  $requisition
     * @return array{string, bool, string}
     */
    private function standing(array $requisition): array
    {
        return [$requisition['situation'], $requisition['is_overdue'], $requisition['due_on']];
    }

    private function requisition(
        string $endsOn,
        ?string $advance,
        ?ExpenseReportStatus $reportStatus = null,
        string $expenses = '0.00',
    ): Requisition {
        $requisition = Requisition::factory()->create([
            'status' => $advance === null ? RequisitionStatus::Approved : RequisitionStatus::AdvanceReceived,
            'approved_amount' => $advance ?? '1000.00',
            'starts_on' => $endsOn,
            'ends_on' => $endsOn,
        ]);

        if ($advance !== null) {
            Payment::factory()->for($requisition)->create(['type' => PaymentType::Advance, 'amount' => $advance]);
        }

        if ($reportStatus !== null) {
            $report = ExpenseReport::factory()->for($requisition)->create(['status' => $reportStatus]);
            Expense::factory()->for($report)->create(['total_amount' => $expenses]);
        }

        return $requisition;
    }
}
