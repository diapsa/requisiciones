<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStage;
use App\Enums\ExpenseReportStatus;
use App\Enums\PaymentType;
use App\Enums\RequisitionStatus;
use App\Enums\Role;
use App\Models\ExpenseReport;
use App\Models\Payment;
use App\Models\Requisition;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleInspection;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $requester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->requester = User::factory()->create()->assignRole(Role::Requester);
    }

    public function test_lists_what_the_requester_has_to_do_the_most_urgent_first(): void
    {
        $draft = $this->requisition(RequisitionStatus::Draft);
        $returned = $this->requisition(RequisitionStatus::Draft);
        $returned->approvals()->create([
            'approver_id' => User::factory()->create()->id,
            'stage' => ApprovalStage::Coordinator,
            'decision' => ApprovalDecision::Returned,
            'comments' => 'Falta el hotel.',
            'decided_at' => now(),
        ]);
        $withoutDeposit = $this->requisition(RequisitionStatus::Approved);
        $tripEnded = $this->requisition(RequisitionStatus::AdvanceReceived, endedDaysAgo: 2);
        $reportInDraft = $this->requisition(RequisitionStatus::AdvanceReceived);
        $this->report($reportInDraft, ExpenseReportStatus::Draft);
        $reportRejected = $this->requisition(RequisitionStatus::AdvanceReceived);
        $this->report($reportRejected, ExpenseReportStatus::Rejected);

        $this->requisition(RequisitionStatus::Submitted);
        $this->report($this->requisition(RequisitionStatus::AdvanceReceived, endedDaysAgo: 2), ExpenseReportStatus::Submitted);
        Requisition::factory()->create(['status' => RequisitionStatus::Draft]);

        $this->actingAs($this->requester)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('attention.0.type', 'returned')
                ->where('attention.0.requisition_id', $returned->id)
                ->where('attention.0.detail', 'Falta el hotel.')
                ->where('attention.1.type', 'report_rejected')
                ->where('attention.1.requisition_id', $reportRejected->id)
                ->where('attention.2.type', 'report_due')
                ->where('attention.2.requisition_id', $tripEnded->id)
                ->where('attention.3.type', 'report_draft')
                ->where('attention.3.requisition_id', $reportInDraft->id)
                ->where('attention.4.type', 'deposit')
                ->where('attention.4.requisition_id', $withoutDeposit->id)
                ->where('attentionTotal', 6)
                ->where('counts', ['in_approval' => 1, 'awaiting_deposit' => 1, 'to_report' => 3]));

        $this->assertNotContains(
            $draft->id,
            array_column($this->actingAs($this->requester)->get(route('dashboard'))->inertiaProps('attention'), 'requisition_id'),
            'Only five rows are listed, so the least urgent one is left out.',
        );
    }

    public function test_stops_asking_for_work_the_requester_already_did(): void
    {
        $resent = $this->requisition(RequisitionStatus::AdvanceReceived, endedDaysAgo: 3);
        $this->report($resent, ExpenseReportStatus::Rejected);
        $this->report($resent, ExpenseReportStatus::Submitted);

        $settled = $this->requisition(RequisitionStatus::Approved, endedDaysAgo: 3);
        $this->report($settled, ExpenseReportStatus::Approved);

        $deposited = $this->requisition(RequisitionStatus::Approved);
        Payment::factory()->for($deposited)->create(['amount' => '100.00']);

        $this->actingAs($this->requester)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('attention', 0)
                ->where('attentionTotal', 0));
    }

    public function test_asks_to_return_the_leftover_until_the_refund_is_registered_and_again_if_it_is_rejected(): void
    {
        $requisition = $this->requisition(RequisitionStatus::AdvanceReceived, endedDaysAgo: 3);
        Payment::factory()->for($requisition)->create(['amount' => '300.00']);
        $this->report($requisition, ExpenseReportStatus::Approved);

        $this->actingAs($this->requester)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('attention', 1)
                ->where('attention.0.type', 'refund')
                ->where('attention.0.requisition_id', $requisition->id)
                ->where('attention.0.amount', '300.00'));

        $refund = Payment::factory()->for($requisition)->create(['type' => PaymentType::Refund, 'amount' => '300.00']);
        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->has('attention', 0));

        $refund->approvals()->create([
            'approver_id' => User::factory()->create()->id,
            'stage' => ApprovalStage::Refund,
            'decision' => ApprovalDecision::Rejected,
            'comments' => 'La imagen no se lee.',
            'decided_at' => now(),
        ]);
        $this->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('attention', 1)
                ->where('attention.0.type', 'refund_rejected')
                ->where('attention.0.detail', 'La imagen no se lee.'));
    }

    public function test_the_recent_requisitions_are_the_last_five_of_the_user(): void
    {
        $requisitions = collect(range(1, 7))->map(fn (): Requisition => $this->requisition(RequisitionStatus::Submitted));
        Requisition::factory()->create(['status' => RequisitionStatus::Submitted]);

        $recent = $this->actingAs($this->requester)
            ->get(route('dashboard'))
            ->inertiaProps('recentRequisitions');

        $this->assertSame(
            $requisitions->reverse()->take(5)->pluck('id')->values()->all(),
            array_column($recent, 'id'),
        );
    }

    public function test_the_recent_requisitions_tell_which_one_is_non_deductible(): void
    {
        $deductible = $this->requisition(RequisitionStatus::Submitted);
        $nonDeductible = $this->requisition(RequisitionStatus::Submitted);
        $nonDeductible->update(['is_deductible' => false]);

        $recent = $this->actingAs($this->requester)
            ->get(route('dashboard'))
            ->inertiaProps('recentRequisitions');

        $isDeductibleById = array_column($recent, 'is_deductible', 'id');
        $this->assertTrue($isDeductibleById[$deductible->id]);
        $this->assertFalse($isDeductibleById[$nonDeductible->id]);
    }

    public function test_lists_the_vehicles_the_user_still_has_to_check(): void
    {
        $pending = VehicleInspection::factory()->for($this->requester, 'inspector')->create();
        VehicleInspection::factory()->for($this->requester, 'inspector')->withAllPoints()->create();
        VehicleInspection::factory()->create();

        $this->actingAs($this->requester)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('assignedInspections', 1)
                ->where('assignedInspections.0.id', $pending->id));
    }

    public function test_lists_the_vehicles_already_back_without_a_recorded_arrival(): void
    {
        $back = ['starts_on' => today()->subDays(2), 'ends_on' => today()];
        $own = Requisition::factory()->for($this->requester, 'requester')->create($back);
        $asRequester = VehicleInspection::factory()->for($own)->withAllPoints()->create();
        $asInspector = VehicleInspection::factory()
            ->for(Requisition::factory()->state([...$back, 'ends_on' => today()->subDay()]))
            ->for($this->requester, 'inspector')
            ->withAllPoints()
            ->create();

        VehicleInspection::factory()->for($own)->create();
        VehicleInspection::factory()->for($own)->withAllPoints()->create(['arrival_km' => 45550]);
        VehicleInspection::factory()->for(Requisition::factory()->state($back))->withAllPoints()->create();
        VehicleInspection::factory()->for($this->requester, 'inspector')->withAllPoints()->create();
        VehicleInspection::factory()
            ->for(Requisition::factory()->state([...$back, 'status' => RequisitionStatus::Closed]))
            ->for($this->requester, 'inspector')
            ->withAllPoints()
            ->create();

        $this->actingAs($this->requester)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('pendingArrivals', 2)
                ->where('pendingArrivals.0.id', $asInspector->id)
                ->where('pendingArrivals.1.id', $asRequester->id));
    }

    #[TestWith([Role::Requester, false, false])]
    #[TestWith([Role::Coordinator, true, false])]
    #[TestWith([Role::Manager, true, true])]
    #[TestWith([Role::Admin, true, true])]
    public function test_each_role_only_gets_the_blocks_it_handles(Role $role, bool $seesApprovals, bool $seesBalances): void
    {
        $user = User::factory()->create()->assignRole($role);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('approvals', fn (mixed $approvals): bool => ($approvals !== null) === $seesApprovals)
                ->where('balances', fn (mixed $balances): bool => ($balances !== null) === $seesBalances));
    }

    public function test_lists_the_active_vehicles_whose_insurance_or_verification_is_close_to_expiring(): void
    {
        $this->travelTo('2026-12-14 10:00:00');
        $coordinator = User::factory()->create()->assignRole(Role::Coordinator);
        Vehicle::factory()->create(['model' => 'Toyota Hilux', 'insurance_expires_on' => '2026-12-29']);
        Vehicle::factory()->create(['model' => 'Nissan NP300', 'insurance_expires_on' => '2027-06-30', 'verification_expires_on' => '2026-12-14']);
        Vehicle::factory()->create(['model' => 'Chevrolet Aveo', 'insurance_expires_on' => '2026-12-30']);
        Vehicle::factory()->inactive()->create(['model' => 'Volkswagen Saveiro', 'insurance_expires_on' => '2026-11-30']);

        $this->actingAs($coordinator)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('expiringDocuments', 2)
                ->where('expiringDocuments.0.model', 'Nissan NP300')
                ->where('expiringDocuments.0.document_warnings', [
                    ['document' => 'verification', 'name' => 'Verificación', 'expires_on' => '2026-12-14', 'remaining_days' => 0, 'status' => 'soon'],
                ])
                ->where('expiringDocuments.1.model', 'Toyota Hilux')
                ->where('expiringDocuments.1.document_warnings.0.remaining_days', 15));

        $this->actingAs($this->requester)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('expiringDocuments', []));
    }

    public function test_the_manager_sees_the_same_totals_as_in_deposits_and_balances(): void
    {
        $manager = User::factory()->create()->assignRole(Role::Manager);
        Requisition::factory()->create(['status' => RequisitionStatus::Approved, 'approved_amount' => '1500.50']);

        $this->actingAs($manager)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('balances.summary.to_deposit', '1500.50')
                ->where('balances.ready_to_settle', 0));
    }

    private function requisition(RequisitionStatus $status, ?int $endedDaysAgo = null): Requisition
    {
        $dates = $endedDaysAgo === null ? [] : [
            'starts_on' => now()->subDays($endedDaysAgo + 2)->toDateString(),
            'ends_on' => now()->subDays($endedDaysAgo)->toDateString(),
        ];

        return Requisition::factory()
            ->for($this->requester, 'requester')
            ->create(['status' => $status, 'approved_amount' => '1000.00', ...$dates]);
    }

    private function report(Requisition $requisition, ExpenseReportStatus $status): void
    {
        ExpenseReport::factory()->for($requisition)->create([
            'status' => $status,
            'sequence' => $requisition->expenseReports()->count() + 1,
        ]);
    }
}
