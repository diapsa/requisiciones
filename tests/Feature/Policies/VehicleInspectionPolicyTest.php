<?php

namespace Tests\Feature\Policies;

use App\Enums\RequisitionStatus;
use App\Enums\Role;
use App\Models\Requisition;
use App\Models\User;
use App\Models\VehicleInspection;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VehicleInspectionPolicyTest extends TestCase
{
    use RefreshDatabase;

    private User $requester;

    private User $inspector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->requester = User::factory()->create()->assignRole(Role::Requester);
        $this->inspector = User::factory()->create()->assignRole(Role::Requester);
    }

    #[DataProvider('statuses')]
    public function test_the_vehicle_is_assigned_and_checked_until_the_requisition_is_finished(RequisitionStatus $status, bool $open): void
    {
        $requisition = Requisition::factory()->for($this->requester, 'requester')->create(['status' => $status]);
        $inspection = VehicleInspection::factory()->for($requisition)->for($this->inspector, 'inspector')->create();
        $checked = VehicleInspection::factory()->for($requisition)->for($this->inspector, 'inspector')->withAllPoints()->create();

        $this->assertSame($open, $this->requester->can('create', [VehicleInspection::class, $requisition]));
        $this->assertSame($open, $this->requester->can('reassign', $inspection));
        $this->assertSame($open, $this->inspector->can('update', $inspection));
        $this->assertSame($open, $this->inspector->can('recordArrival', $checked));
        $this->assertSame($open, $this->requester->can('recordArrival', $checked));
    }

    /**
     * @return array<string, array{RequisitionStatus, bool}>
     */
    public static function statuses(): array
    {
        return [
            'draft' => [RequisitionStatus::Draft, true],
            'submitted' => [RequisitionStatus::Submitted, true],
            'approved' => [RequisitionStatus::Approved, true],
            'advance received' => [RequisitionStatus::AdvanceReceived, true],
            'rejected' => [RequisitionStatus::Rejected, false],
            'closed' => [RequisitionStatus::Closed, false],
            'cancelled' => [RequisitionStatus::Cancelled, false],
        ];
    }

    public function test_the_requester_assigns_but_only_the_responsible_person_fills_in_the_checklist(): void
    {
        $requisition = Requisition::factory()->for($this->requester, 'requester')->create();
        $inspection = VehicleInspection::factory()->for($requisition)->for($this->inspector, 'inspector')->create();

        $this->assertFalse($this->requester->can('update', $inspection));
        $this->assertFalse($this->inspector->can('create', [VehicleInspection::class, $requisition]));
        $this->assertFalse($this->inspector->can('reassign', $inspection));
        $this->assertTrue($this->inspector->can('view', $inspection));
        $this->assertTrue($this->inspector->can('view', $requisition));
    }

    public function test_the_responsible_person_cannot_be_changed_once_the_check_is_done(): void
    {
        $requisition = Requisition::factory()->for($this->requester, 'requester')->create();
        $inspection = VehicleInspection::factory()->for($requisition)->for($this->inspector, 'inspector')->withAllPoints()->create();

        $this->assertFalse($this->requester->can('reassign', $inspection));
        $this->assertTrue($this->inspector->can('update', $inspection));
    }

    public function test_the_arrival_is_recorded_once_the_vehicle_was_checked(): void
    {
        $requisition = Requisition::factory()->for($this->requester, 'requester')->create();
        $pending = VehicleInspection::factory()->for($requisition)->for($this->inspector, 'inspector')->create();

        $this->assertFalse($this->inspector->can('recordArrival', $pending));
        $this->assertFalse($this->requester->can('recordArrival', $pending));
    }

    #[DataProvider('otherRoles')]
    public function test_others_only_view_the_inspection_when_they_see_every_requisition(Role $role, bool $canView): void
    {
        $user = User::factory()->create()->assignRole($role);
        $requisition = Requisition::factory()->for($this->requester, 'requester')->create();
        $inspection = VehicleInspection::factory()->for($requisition)->for($this->inspector, 'inspector')->create();

        $this->assertFalse($user->can('create', [VehicleInspection::class, $requisition]));
        $this->assertFalse($user->can('reassign', $inspection));
        $this->assertFalse($user->can('update', $inspection));
        $this->assertFalse($user->can('recordArrival', VehicleInspection::factory()->for($requisition)->for($this->inspector, 'inspector')->withAllPoints()->create()));
        $this->assertSame($canView, $user->can('view', $inspection));
    }

    /**
     * @return array<string, array{Role, bool}>
     */
    public static function otherRoles(): array
    {
        return [
            'another requester' => [Role::Requester, false],
            'coordinator' => [Role::Coordinator, true],
            'manager' => [Role::Manager, true],
        ];
    }
}
