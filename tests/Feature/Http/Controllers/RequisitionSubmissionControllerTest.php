<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\RequisitionStatus;
use App\Enums\Role;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequisitionSubmissionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_sends_a_draft_with_items_to_authorization(): void
    {
        $requester = $this->requester();
        $requisition = Requisition::factory()->for($requester, 'requester')->create(['approved_amount' => 0]);
        RequisitionItem::factory()->for($requisition)->create(['amount' => '500.00']);

        $this->actingAs($requester)
            ->post(route('requisitions.submission.store', $requisition), ['terms' => 'on'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('requisitions.show', $requisition))
            ->assertInertiaFlash('toast.message', "Se envió {$requisition->number} a autorización.");

        $requisition->refresh();
        $this->assertSame(RequisitionStatus::Submitted, $requisition->status);
        $this->assertNotNull($requisition->submitted_at);
        $this->assertNotNull($requisition->terms_accepted_at);
        $this->assertSame('500.00', $requisition->approved_amount);
    }

    public function test_requires_accepting_the_policies(): void
    {
        $requester = $this->requester();
        $requisition = Requisition::factory()->for($requester, 'requester')->create();
        RequisitionItem::factory()->for($requisition)->create();

        $this->actingAs($requester)
            ->post(route('requisitions.submission.store', $requisition))
            ->assertSessionHasErrors(['terms' => 'Acepta las políticas para enviar la requisición.']);

        $this->assertSame(RequisitionStatus::Draft, $requisition->refresh()->status);
    }

    public function test_does_not_send_a_draft_without_items(): void
    {
        $requester = $this->requester();
        $requisition = Requisition::factory()->for($requester, 'requester')->create();

        $this->actingAs($requester)
            ->post(route('requisitions.submission.store', $requisition), ['terms' => 'on'])
            ->assertSessionHasErrors(['requisition' => 'Agrega al menos una partida antes de enviarla.']);

        $this->assertSame(RequisitionStatus::Draft, $requisition->refresh()->status);
    }

    public function test_does_not_send_it_when_there_is_no_coordinator_to_give_the_first_authorization(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $requester = User::factory()->create()->assignRole(Role::Requester);
        $requisition = Requisition::factory()->for($requester, 'requester')->create();
        RequisitionItem::factory()->for($requisition)->create();

        $this->actingAs($requester)
            ->post(route('requisitions.submission.store', $requisition), ['terms' => 'on'])
            ->assertSessionHasErrors(['requisition' => 'No hay ningún coordinador que pueda autorizarla. Pídele al administrador que le dé ese rol a alguien en Usuarios.']);

        $this->assertSame(RequisitionStatus::Draft, $requisition->refresh()->status);
    }

    public function test_does_not_send_it_when_the_only_coordinator_is_deactivated(): void
    {
        $this->seed(RolePermissionSeeder::class);
        User::factory()->deactivated()->create()->assignRole(Role::Coordinator);
        $requester = User::factory()->create()->assignRole(Role::Requester);
        $requisition = Requisition::factory()->for($requester, 'requester')->create();
        RequisitionItem::factory()->for($requisition)->create();

        $this->actingAs($requester)
            ->post(route('requisitions.submission.store', $requisition), ['terms' => 'on'])
            ->assertSessionHasErrors('requisition');

        $this->assertSame(RequisitionStatus::Draft, $requisition->refresh()->status);
    }

    public function test_the_only_coordinator_sends_their_own_requisition_because_they_can_authorize_it(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $onlyCoordinator = User::factory()->create()->assignRole(Role::Coordinator);
        $requisition = Requisition::factory()->for($onlyCoordinator, 'requester')->create();
        RequisitionItem::factory()->for($requisition)->create();

        $this->actingAs($onlyCoordinator)
            ->post(route('requisitions.submission.store', $requisition), ['terms' => 'on'])
            ->assertSessionHasNoErrors();

        $this->assertSame(RequisitionStatus::Submitted, $requisition->refresh()->status);
    }

    public function test_only_the_requester_sends_their_own_draft(): void
    {
        $requester = $this->requester();
        $alreadySent = Requisition::factory()->for($requester, 'requester')->create(['status' => RequisitionStatus::Submitted]);
        $someoneElsesDraft = Requisition::factory()->create();

        foreach ([$alreadySent, $someoneElsesDraft] as $requisition) {
            RequisitionItem::factory()->for($requisition)->create();

            $this->actingAs($requester)
                ->post(route('requisitions.submission.store', $requisition), ['terms' => 'on'])
                ->assertForbidden();
        }

        $this->assertSame(RequisitionStatus::Draft, $someoneElsesDraft->refresh()->status);
    }

    /**
     * A requester, and a coordinator who can give the first authorization.
     */
    private function requester(): User
    {
        $this->seed(RolePermissionSeeder::class);
        User::factory()->create()->assignRole(Role::Coordinator);

        return User::factory()->create()->assignRole(Role::Requester);
    }
}
