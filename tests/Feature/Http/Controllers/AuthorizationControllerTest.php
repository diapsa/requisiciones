<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStage;
use App\Enums\ExpenseReportStatus;
use App\Enums\RequisitionStatus;
use App\Enums\Role;
use App\Models\Expense;
use App\Models\ExpenseReport;
use App\Models\Requisition;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthorizationControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $coordinator;

    private User $manager;

    private Requisition $waitingForCoordinator;

    private Requisition $fromAnotherRequester;

    private Requisition $waitingForManager;

    private Requisition $coordinatorsOwn;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->coordinator = User::factory()->create()->assignRole(Role::Coordinator);
        $this->manager = User::factory()->create()->assignRole(Role::Manager);
        $requester = User::factory()->create(['name' => 'Daniel Herrera'])->assignRole(Role::Requester);
        $anotherRequester = User::factory()->create()->assignRole(Role::Requester);

        $this->waitingForCoordinator = $this->sent($requester, hoursAgo: 3);
        $this->fromAnotherRequester = $this->sent($anotherRequester, hoursAgo: 2);
        $this->waitingForManager = $this->sent($requester, hoursAgo: 1);
        $this->waitingForManager->approvals()->create([
            'approver_id' => $this->coordinator->id,
            'stage' => ApprovalStage::Coordinator,
            'decision' => ApprovalDecision::Approved,
            'decided_at' => now(),
        ]);
        $this->coordinatorsOwn = $this->sent($this->coordinator, hoursAgo: 1);
        Requisition::factory()->for($requester, 'requester')->create();
    }

    public function test_any_coordinator_sees_what_no_coordinator_has_authorized_including_their_own(): void
    {
        $this->actingAs($this->coordinator)
            ->get(route('authorizations.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('authorizations/index')
                ->has('requisitions', 3)
                ->where('requisitions.0.number', $this->waitingForCoordinator->number)
                ->where('requisitions.0.requester', 'Daniel Herrera')
                ->where('requisitions.0.stage', 'Coordinador')
                ->where('requisitions.1.number', $this->fromAnotherRequester->number)
                ->where('requisitions.2.number', $this->coordinatorsOwn->number)
            );
    }

    public function test_a_manager_does_not_see_their_own_requisition_waiting_for_the_final_authorization(): void
    {
        $managersOwn = $this->sent($this->manager, hoursAgo: 1);
        $managersOwn->approvals()->create([
            'approver_id' => $this->coordinator->id,
            'stage' => ApprovalStage::Coordinator,
            'decision' => ApprovalDecision::Approved,
            'decided_at' => now(),
        ]);

        $this->actingAs($this->manager)
            ->get(route('authorizations.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('requisitions', 1)
                ->where('requisitions.0.number', $this->waitingForManager->number)
            );
    }

    public function test_the_queue_tells_a_non_deductible_requisition(): void
    {
        $this->waitingForCoordinator->update(['is_deductible' => false]);

        $this->actingAs($this->coordinator)
            ->get(route('authorizations.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('requisitions.0.number', $this->waitingForCoordinator->number)
                ->where('requisitions.0.is_deductible', false)
                ->where('requisitions.1.is_deductible', true)
            );
    }

    public function test_a_manager_sees_what_the_coordinators_already_authorized(): void
    {
        $this->actingAs($this->manager)
            ->get(route('authorizations.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('requisitions', 1)
                ->where('requisitions.0.number', $this->waitingForManager->number)
                ->where('requisitions.0.stage', 'Gerente')
            );
    }

    public function test_an_administrator_sees_every_sent_requisition(): void
    {
        $this->actingAs(User::factory()->create()->assignRole(Role::Admin))
            ->get(route('authorizations.index'))
            ->assertInertia(fn (Assert $page) => $page->has('requisitions', 4));
    }

    public function test_a_requester_has_nothing_to_authorize(): void
    {
        $this->actingAs(User::factory()->create()->assignRole(Role::Requester))
            ->get(route('authorizations.index'))
            ->assertForbidden();
    }

    public function test_report_queue_only_shows_eligible_reviews_at_the_current_stage(): void
    {
        $this->waitingForCoordinator->update(['is_deductible' => false]);
        $first = ExpenseReport::factory()->for($this->waitingForCoordinator)->create([
            'status' => ExpenseReportStatus::Submitted,
        ]);
        Expense::factory()->for($first)->create(['line_number' => 1, 'total_amount' => '250.00']);
        Expense::factory()->for($first)->create(['line_number' => 2, 'total_amount' => '100.50']);
        $second = ExpenseReport::factory()->for($this->waitingForManager)->create([
            'status' => ExpenseReportStatus::Submitted,
        ]);
        $second->approvals()->create([
            'approver_id' => $this->coordinator->id,
            'stage' => ApprovalStage::Coordinator,
            'decision' => ApprovalDecision::Approved,
            'decided_at' => now(),
        ]);

        ExpenseReport::factory()->for($this->sent($this->coordinator, hoursAgo: 1))->create([
            'status' => ExpenseReportStatus::Submitted,
        ]);
        ExpenseReport::factory()->for($this->waitingForCoordinator)->create(['sequence' => 2]);
        ExpenseReport::factory()->for($this->waitingForCoordinator)->create([
            'sequence' => 3,
            'status' => ExpenseReportStatus::Approved,
        ]);
        ExpenseReport::factory()->for($this->waitingForCoordinator)->create([
            'sequence' => 4,
            'status' => ExpenseReportStatus::Rejected,
        ]);

        $this->actingAs($this->coordinator)->get(route('authorizations.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('expenseReports', 1)
                ->where('expenseReports.0.id', $first->id)
                ->where('expenseReports.0.total', '350.50')
                ->where('expenseReports.0.is_deductible', false)
                ->where('expenseReports.0.stage', 'Coordinador'));

        $this->actingAs($this->manager)->get(route('authorizations.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('expenseReports', 1)
                ->where('expenseReports.0.id', $second->id)
                ->where('expenseReports.0.stage', 'Gerente'));

        $admin = User::factory()->create()->assignRole(Role::Admin);
        ExpenseReport::factory()->for($this->sent($admin, hoursAgo: 1))->create([
            'status' => ExpenseReportStatus::Submitted,
        ]);

        $this->actingAs($admin)->get(route('authorizations.index'))
            ->assertInertia(fn (Assert $page) => $page->has('expenseReports', 3));
    }

    private function sent(User $requester, int $hoursAgo): Requisition
    {
        return Requisition::factory()->for($requester, 'requester')->create([
            'status' => RequisitionStatus::Submitted,
            'submitted_at' => now()->subHours($hoursAgo),
        ]);
    }
}
