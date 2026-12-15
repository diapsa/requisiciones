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
use Tests\TestCase;

class RequisitionDecisionControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $coordinator;

    private User $manager;

    private User $requester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->coordinator = User::factory()->create()->assignRole(Role::Coordinator);
        $this->manager = User::factory()->create()->assignRole(Role::Manager);
        $this->requester = User::factory()->create()->assignRole(Role::Requester);
    }

    public function test_the_coordinator_authorizes_and_it_waits_for_the_manager(): void
    {
        $requisition = $this->sentRequisition();

        $this->actingAs($this->coordinator)
            ->post(route('requisitions.decision.store', $requisition), ['decision' => 'approved'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('authorizations.index'))
            ->assertInertiaFlash('toast.message', "Autorizaste {$requisition->number}.");

        $requisition->refresh();
        $this->assertSame(RequisitionStatus::Submitted, $requisition->status);
        $this->assertSame(ApprovalStage::Manager, $requisition->currentApprovalStage());
        $this->assertTrue($requisition->approvals()->sole()->approver->is($this->coordinator));
    }

    public function test_the_manager_gives_the_final_authorization(): void
    {
        $requisition = $this->sentRequisition();
        $this->decide($requisition, $this->coordinator, ApprovalStage::Coordinator, ApprovalDecision::Approved);

        $this->actingAs($this->manager)
            ->post(route('requisitions.decision.store', $requisition), ['decision' => 'approved', 'comments' => 'Adelante.'])
            ->assertSessionHasNoErrors();

        $requisition->refresh();
        $this->assertSame(RequisitionStatus::Approved, $requisition->status);
        $this->assertNull($requisition->currentApprovalStage());
        $this->assertSame('Adelante.', $requisition->approvals()->where('stage', ApprovalStage::Manager)->sole()->comments);
    }

    public function test_the_manager_cannot_decide_before_the_coordinator(): void
    {
        $requisition = $this->sentRequisition();

        $this->actingAs($this->manager)
            ->post(route('requisitions.decision.store', $requisition), ['decision' => 'approved'])
            ->assertForbidden();

        $this->assertSame(0, $requisition->approvals()->count());
    }

    public function test_returning_needs_a_reason_and_sends_it_back_to_draft(): void
    {
        $requisition = $this->sentRequisition();

        $this->actingAs($this->coordinator)
            ->post(route('requisitions.decision.store', $requisition), ['decision' => 'returned'])
            ->assertSessionHasErrors(['comments' => 'Explica el motivo para que el solicitante sepa qué hacer.']);

        $this->actingAs($this->coordinator)
            ->post(route('requisitions.decision.store', $requisition), ['decision' => 'returned', 'comments' => 'Faltan las casetas.'])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', "Devolviste {$requisition->number} al solicitante para corregirla.");

        $this->assertSame(RequisitionStatus::Draft, $requisition->refresh()->status);
        $this->assertTrue($this->requester->can('update', $requisition));
    }

    public function test_a_requisition_sent_again_starts_over_with_the_coordinator(): void
    {
        $requisition = $this->sentRequisition();
        $this->decide($requisition, $this->coordinator, ApprovalStage::Coordinator, ApprovalDecision::Approved);
        $this->decide($requisition, $this->manager, ApprovalStage::Manager, ApprovalDecision::Returned);

        $this->travel(1)->minute();
        $requisition->update(['status' => RequisitionStatus::Submitted, 'submitted_at' => now()]);

        $this->assertSame(ApprovalStage::Coordinator, $requisition->refresh()->currentApprovalStage());
        $this->actingAs($this->manager)
            ->post(route('requisitions.decision.store', $requisition), ['decision' => 'approved'])
            ->assertForbidden();
    }

    public function test_rejecting_needs_a_reason_and_ends_the_requisition(): void
    {
        $requisition = $this->sentRequisition();

        $this->actingAs($this->coordinator)
            ->post(route('requisitions.decision.store', $requisition), ['decision' => 'rejected', 'comments' => 'El cliente canceló la visita.'])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', "Rechazaste {$requisition->number}.");

        $this->assertSame(RequisitionStatus::Rejected, $requisition->refresh()->status);
        $this->assertNull($requisition->currentApprovalStage());
    }

    public function test_any_coordinator_decides_at_the_first_stage(): void
    {
        $requisition = $this->sentRequisition();
        $anotherCoordinator = User::factory()->create()->assignRole(Role::Coordinator);

        $this->actingAs($anotherCoordinator)
            ->post(route('requisitions.decision.store', $requisition), ['decision' => 'approved'])
            ->assertSessionHasNoErrors();

        $this->assertSame(ApprovalStage::Manager, $requisition->refresh()->currentApprovalStage());
    }

    public function test_a_coordinator_authorizes_their_own_requisition_and_it_waits_for_the_manager(): void
    {
        $ownRequisition = Requisition::factory()->for($this->coordinator, 'requester')->create([
            'status' => RequisitionStatus::Submitted,
            'submitted_at' => now()->subHour(),
        ]);

        $this->actingAs($this->coordinator)
            ->post(route('requisitions.decision.store', $ownRequisition), ['decision' => 'approved'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('authorizations.index'));

        $ownRequisition->refresh();
        $this->assertSame(RequisitionStatus::Submitted, $ownRequisition->status);
        $this->assertSame(ApprovalStage::Manager, $ownRequisition->currentApprovalStage());
        $this->assertTrue($ownRequisition->approvals()->sole()->approver->is($this->coordinator));
    }

    public function test_a_manager_does_not_give_the_final_authorization_of_their_own_requisition(): void
    {
        $ownRequisition = Requisition::factory()->for($this->manager, 'requester')->create([
            'status' => RequisitionStatus::Submitted,
            'submitted_at' => now()->subHour(),
        ]);
        $this->decide($ownRequisition, $this->coordinator, ApprovalStage::Coordinator, ApprovalDecision::Approved);

        $this->actingAs($this->manager)
            ->post(route('requisitions.decision.store', $ownRequisition), ['decision' => 'approved'])
            ->assertForbidden();

        $this->assertSame(ApprovalStage::Manager, $ownRequisition->refresh()->currentApprovalStage());
        $this->assertSame(1, $ownRequisition->approvals()->count());
    }

    public function test_nobody_decides_on_a_requisition_that_is_not_waiting(): void
    {
        $draft = Requisition::factory()->for($this->requester, 'requester')->create();
        $administrator = User::factory()->create()->assignRole(Role::Admin);

        $this->actingAs($administrator)
            ->post(route('requisitions.decision.store', $draft), ['decision' => 'approved'])
            ->assertSessionHasErrors(['decision' => 'Esta requisición no está esperando una autorización.']);

        $this->assertSame(0, $draft->approvals()->count());
    }

    private function sentRequisition(): Requisition
    {
        return Requisition::factory()->for($this->requester, 'requester')->create([
            'status' => RequisitionStatus::Submitted,
            'submitted_at' => now()->subHour(),
        ]);
    }

    private function decide(Requisition $requisition, User $approver, ApprovalStage $stage, ApprovalDecision $decision): void
    {
        $requisition->approvals()->create([
            'approver_id' => $approver->id,
            'stage' => $stage,
            'decision' => $decision,
            'comments' => $decision === ApprovalDecision::Approved ? null : 'Motivo',
            'decided_at' => now(),
        ]);
    }
}
