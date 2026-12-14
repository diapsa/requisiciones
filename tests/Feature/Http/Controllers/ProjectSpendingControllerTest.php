<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\ExpenseReportStatus;
use App\Enums\PaymentType;
use App\Enums\RequisitionStatus;
use App\Enums\Role;
use App\Models\Expense;
use App\Models\ExpenseReport;
use App\Models\ExpenseType;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class ProjectSpendingControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private ExpenseType $lodging;

    private ExpenseType $meals;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->manager = User::factory()->create()->assignRole(Role::Manager);
        $this->lodging = ExpenseType::factory()->create(['name' => 'Hospedaje', 'sort_order' => 1]);
        $this->meals = ExpenseType::factory()->create(['name' => 'Alimentos', 'sort_order' => 2]);
        $this->travelTo('2026-12-10');
    }

    /** @return array<string, array{string}> */
    public static function reportRoutes(): array
    {
        return [
            'gasto por proyecto' => ['reports.project-spending.index'],
            'excel de gasto por proyecto' => ['reports.project-spending.export'],
            'saldos pendientes' => ['reports.pending-balances.index'],
            'excel de saldos pendientes' => ['reports.pending-balances.export'],
        ];
    }

    #[DataProvider('reportRoutes')]
    public function test_only_managers_and_admins_see_the_reports(string $routeName): void
    {
        foreach ([Role::Requester, Role::Coordinator] as $role) {
            $this->actingAs(User::factory()->create()->assignRole($role))
                ->get(route($routeName))
                ->assertForbidden();
        }

        foreach ([$this->manager, User::factory()->create()->assignRole(Role::Admin)] as $user) {
            $this->actingAs($user)->get(route($routeName))->assertOk();
        }
    }

    public function test_adds_what_each_project_was_authorized_deposited_and_spent_by_expense_type(): void
    {
        $project = Project::factory()->create(['code' => 'P-001', 'name' => 'Whirlpool']);

        $first = $this->requisition($project, '2026-12-01', '1000.10', ['lodging' => '600.05', 'meals' => '400.05']);
        Payment::factory()->for($first)->create(['amount' => '1000.10']);
        Payment::factory()->for($first)->create(['type' => PaymentType::Refund, 'amount' => '50.00']);
        $this->report($first, ExpenseReportStatus::Approved, ['lodging' => '650.20', 'meals' => '0.10']);
        $this->report($first, ExpenseReportStatus::Rejected, ['meals' => '999.00']);
        $this->report($first, ExpenseReportStatus::Submitted, ['meals' => '888.00']);

        $second = $this->requisition($project, '2026-12-31', '200.20', ['meals' => '200.20'], RequisitionStatus::Closed);
        $this->report($second, ExpenseReportStatus::Approved, ['meals' => '200.30']);

        $this->actingAs($this->manager)
            ->get(route('reports.project-spending.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('reports/project-spending')
                ->where('filters', ['from' => '2026-12-01', 'to' => '2026-12-31'])
                ->has('projects', 1)
                ->where('projects.0.code', 'P-001')
                ->where('projects.0.requisitions', 2)
                ->where('projects.0.authorized', '1200.30')
                ->where('projects.0.deposited', '1000.10')
                ->where('projects.0.spent', '850.60')
                ->where('projects.0.difference', '349.70')
                ->where('projects.0.expense_types', [
                    ['name' => 'Hospedaje', 'authorized' => '600.05', 'spent' => '650.20', 'difference' => '-50.15'],
                    ['name' => 'Alimentos', 'authorized' => '600.25', 'spent' => '200.40', 'difference' => '399.85'],
                ])
                ->where('totals', [
                    'requisitions' => 2,
                    'authorized' => '1200.30',
                    'deposited' => '1000.10',
                    'spent' => '850.60',
                    'difference' => '349.70',
                ]));
    }

    public function test_counts_only_authorized_requisitions_requested_within_the_period(): void
    {
        $project = Project::factory()->create();
        $inside = [
            $this->requisition($project, '2026-11-01', '1.00', ['meals' => '1.00']),
            $this->requisition($project, '2026-11-30', '2.00', ['meals' => '2.00'], RequisitionStatus::AdvanceReceived),
            $this->requisition($project, '2026-11-15', '4.00', ['meals' => '4.00'], RequisitionStatus::Closed),
        ];

        $this->requisition($project, '2026-10-31', '8.00', ['meals' => '8.00']);
        $this->requisition($project, '2026-12-01', '16.00', ['meals' => '16.00']);

        foreach ([RequisitionStatus::Draft, RequisitionStatus::Submitted, RequisitionStatus::Rejected, RequisitionStatus::Cancelled] as $status) {
            $this->requisition($project, '2026-11-10', '32.00', ['meals' => '32.00'], $status);
        }

        $this->actingAs($this->manager)
            ->get(route('reports.project-spending.index', ['from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters', ['from' => '2026-11-01', 'to' => '2026-11-30'])
                ->where('totals.requisitions', count($inside))
                ->where('totals.authorized', '7.00'));
    }

    public function test_the_period_cannot_end_before_it_starts(): void
    {
        $this->actingAs($this->manager)
            ->get(route('reports.project-spending.index', ['from' => '2026-11-30', 'to' => '2026-11-01']))
            ->assertSessionHasErrors('to');
    }

    public function test_downloads_the_report_as_an_excel_file_with_a_sheet_by_expense_type(): void
    {
        $project = Project::factory()->create(['code' => 'P-001', 'name' => '=1+1']);
        $requisition = $this->requisition($project, '2026-11-05', '1500.50', ['lodging' => '1500.50']);
        Payment::factory()->for($requisition)->create(['amount' => '1500.50']);
        $this->report($requisition, ExpenseReportStatus::Approved, ['lodging' => '1600.75']);

        $response = $this->actingAs($this->manager)
            ->get(route('reports.project-spending.export', ['from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertOk()
            ->assertDownload('gasto-por-proyecto-2026-11-01-a-2026-11-30.xlsx');

        $this->assertInstanceOf(BinaryFileResponse::class, $response->baseResponse);
        $workbook = IOFactory::load($response->baseResponse->getFile()->getPathname());

        $byProject = $workbook->getSheetByName('Por proyecto');
        $this->assertNotNull($byProject);
        $this->assertStringContainsString('Requisiciones pedidas del 01/11/2026 al 30/11/2026', (string) $byProject->getCell('B5')->getValue());
        $this->assertSame(
            [['Autorizado', 'Depositado', null, 'Comprobado', null, 'Diferencia', null], [1500.5, 1500.5, null, 1600.75, null, -100.25, null]],
            $byProject->rangeToArray('B7:H8', calculateFormulas: false, formatData: false),
        );
        $this->assertSame(
            [
                ['Proyecto', 'Código', 'Requisiciones', 'Autorizado', 'Depositado', 'Comprobado', 'Diferencia'],
                ['=1+1', 'P-001', 1, 1500.5, 1500.5, 1600.75, -100.25],
                ['Total', null, 1, 1500.5, 1500.5, 1600.75, -100.25],
            ],
            $byProject->rangeToArray('B10:H12', calculateFormulas: false, formatData: false),
        );
        $this->assertSame(DataType::TYPE_STRING, $byProject->getCell('B11')->getDataType());
        $this->assertSame('"$"#,##0.00;-"$"#,##0.00', $byProject->getStyle('H11')->getNumberFormat()->getFormatCode());

        $byType = $workbook->getSheetByName('Por tipo de gasto');
        $this->assertNotNull($byType);
        $this->assertSame(
            [
                ['Tipo de gasto', 'Autorizado', 'Comprobado', 'Diferencia'],
                ['=1+1 · P-001', null, null, null],
                ['Hospedaje', 1500.5, 1600.75, -100.25],
            ],
            $byType->rangeToArray('B7:E9', calculateFormulas: false, formatData: false),
        );
    }

    /**
     * @param  array<'lodging'|'meals', string>  $items
     */
    private function requisition(
        Project $project,
        string $requestedOn,
        string $approvedAmount,
        array $items,
        RequisitionStatus $status = RequisitionStatus::Approved,
    ): Requisition {
        $requisition = Requisition::factory()->for($project)->create([
            'requested_on' => $requestedOn,
            'status' => $status,
            'approved_amount' => $approvedAmount,
        ]);

        foreach ($items as $type => $amount) {
            RequisitionItem::factory()->for($requisition)->create([
                'expense_type_id' => $this->{$type}->id,
                'unit_price' => $amount,
                'amount' => $amount,
            ]);
        }

        return $requisition;
    }

    /**
     * @param  array<'lodging'|'meals', string>  $expenses
     */
    private function report(Requisition $requisition, ExpenseReportStatus $status, array $expenses): void
    {
        $report = ExpenseReport::factory()->for($requisition)->create([
            'status' => $status,
            'sequence' => $requisition->expenseReports()->count() + 1,
        ]);

        foreach ($expenses as $type => $amount) {
            Expense::factory()->for($report)->create([
                'expense_type_id' => $this->{$type}->id,
                'line_number' => $report->expenses()->count() + 1,
                'total_amount' => $amount,
            ]);
        }
    }
}
