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

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    #[DataProvider('statuses')]
    public function test_the_requester_inspects_the_vehicle_until_the_requisition_is_finished(RequisitionStatus $status, bool $allowed): void
    {
        $requester = User::factory()->create()->assignRole(Role::Requester);
        $requisition = Requisition::factory()->for($requester, 'requester')->create(['status' => $status]);
        $inspection = VehicleInspection::factory()->for($requisition)->create();

        $this->assertSame($allowed, $requester->can('create', [VehicleInspection::class, $requisition]));
        $this->assertSame($allowed, $requester->can('update', $inspection));
        $this->assertTrue($requester->can('view', $inspection));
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

    #[DataProvider('otherRoles')]
    public function test_others_who_see_the_requisition_only_view_the_inspection(Role $role, bool $canView): void
    {
        $user = User::factory()->create()->assignRole($role);
        $requisition = Requisition::factory()->create();
        $inspection = VehicleInspection::factory()->for($requisition)->create();

        $this->assertFalse($user->can('create', [VehicleInspection::class, $requisition]));
        $this->assertFalse($user->can('update', $inspection));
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
