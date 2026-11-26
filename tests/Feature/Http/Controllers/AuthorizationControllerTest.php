<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStage;
use App\Enums\RequisitionStatus;
use App\Enums\Role;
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

    private Requisition $waitingForManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->coordinator = User::factory()->create()->assignRole(Role::Coordinator);
        $this->manager = User::factory()->create()->assignRole(Role::Manager);
        $teamMember = User::factory()->create(['name' => 'Daniel Herrera', 'coordinator_id' => $this->coordinator->id])->assignRole(Role::Requester);
        $otherTeamMember = User::factory()->create(['coordinator_id' => User::factory()->create()->id])->assignRole(Role::Requester);

        $this->waitingForCoordinator = $this->sent($teamMember);
        $this->waitingForManager = $this->sent($teamMember);
        $this->waitingForManager->approvals()->create([
            'approver_id' => $this->coordinator->id,
            'stage' => ApprovalStage::Coordinator,
            'decision' => ApprovalDecision::Approved,
            'decided_at' => now(),
        ]);
        $this->sent($otherTeamMember);
        Requisition::factory()->for($teamMember, 'requester')->create();
    }

    public function test_a_coordinator_sees_what_their_team_sent_and_they_have_not_authorized(): void
    {
        $this->actingAs($this->coordinator)
            ->get(route('authorizations.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('authorizations/index')
                ->has('requisitions', 1)
                ->where('requisitions.0.number', $this->waitingForCoordinator->number)
                ->where('requisitions.0.requester', 'Daniel Herrera')
                ->where('requisitions.0.stage', 'Coordinador')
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
            ->assertInertia(fn (Assert $page) => $page->has('requisitions', 3));
    }

    public function test_a_requester_has_nothing_to_authorize(): void
    {
        $this->actingAs(User::factory()->create()->assignRole(Role::Requester))
            ->get(route('authorizations.index'))
            ->assertForbidden();
    }

    private function sent(User $requester): Requisition
    {
        return Requisition::factory()->for($requester, 'requester')->create([
            'status' => RequisitionStatus::Submitted,
            'submitted_at' => now()->subHour(),
        ]);
    }
}
