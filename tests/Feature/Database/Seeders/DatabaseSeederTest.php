<?php

namespace Tests\Feature\Database\Seeders;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStage;
use App\Enums\RequisitionStatus;
use App\Models\Requisition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_verified_administrator_from_configured_credentials(): void
    {
        config(['app.admin_email' => 'admin@example.com', 'app.admin_password' => 'secret-password']);

        $this->seed();

        $administrator = User::query()->where('email', 'admin@example.com')->sole();
        $this->assertTrue($administrator->hasRole('admin'));
        $this->assertNotNull($administrator->email_verified_at);
        $this->assertTrue(Hash::check('secret-password', $administrator->password));
    }

    public function test_creates_one_test_user_per_role_in_local_environment(): void
    {
        $this->app['env'] = 'local';

        $this->seed();

        $requester = User::query()->where('email', 'solicitante@requisiciones.test')->sole();
        $coordinator = User::query()->where('email', 'coordinador@requisiciones.test')->sole();
        $manager = User::query()->where('email', 'gerente@requisiciones.test')->sole();

        $this->assertTrue($requester->hasRole('requester'));
        $this->assertTrue($coordinator->hasRole('coordinator'));
        $this->assertTrue($manager->hasRole('manager'));
        $this->assertSame($coordinator->id, $requester->coordinator_id);
        $this->assertTrue(Hash::check('password', $requester->password));
        $this->assertSame('Daniel Herrera Ortiz', $requester->name);
    }

    public function test_gives_local_users_what_a_requisition_needs_without_duplicating_on_a_second_run(): void
    {
        $this->app['env'] = 'local';

        $this->seed();
        $this->seed();

        $requester = User::query()->where('email', 'solicitante@requisiciones.test')->sole();
        $this->assertSame(['requester'], $requester->getRoleNames()->all());
        $this->assertSame(1, $requester->bankAccounts()->where('is_active', true)->count());
        $this->assertSame('Daniel Herrera Ortiz', $requester->bankAccounts()->sole()->account_holder);
        $this->assertDatabaseCount('departments', 1);
        $this->assertDatabaseCount('projects', 3);
        $this->assertDatabaseHas('projects', ['code' => 'AUTOPARTES', 'name' => 'Autopartes Ramos Arizpe']);
        $this->assertDatabaseHas('business_units', ['code' => 'SALT']);
        $this->assertDatabaseCount('vehicles', 3);
    }

    public function test_creates_demo_requisitions_in_each_stage_with_calculated_totals_only_once(): void
    {
        $this->app['env'] = 'local';

        $this->seed();
        $this->seed();

        $requisitions = Requisition::query()->orderBy('sequence')->get();
        $this->assertSame(
            ['001_SALT_AUTOPARTES', '002_SALT_ENVASES', '003_SALT_ACEROS', '004_SALT_ENVASES'],
            $requisitions->pluck('number')->all(),
        );
        $this->assertSame(
            [RequisitionStatus::Approved, RequisitionStatus::Rejected, RequisitionStatus::Submitted, RequisitionStatus::Draft],
            $requisitions->pluck('status')->all(),
        );
        $this->assertSame(['1074.93', '3026.93', '6610.00', '1640.93'], $requisitions->pluck('approved_amount')->all());
        $this->assertSame(['solicitante@requisiciones.test'], $requisitions->map(fn (Requisition $requisition) => $requisition->requester?->email)->unique()->values()->all());
        $this->assertSame(
            [ApprovalStage::Coordinator, ApprovalStage::Manager],
            $requisitions[0]->approvals()->orderBy('decided_at')->get()->pluck('stage')->all(),
        );
        $this->assertSame(ApprovalDecision::Rejected, $requisitions[1]->approvals()->sole()->decision);
        $this->assertNull($requisitions[3]->submitted_at);
        $this->assertDatabaseCount('expense_rates', 3);
    }

    public function test_does_not_create_test_data_outside_the_local_environment(): void
    {
        $this->seed();

        $this->assertDatabaseCount('bank_accounts', 0);
        $this->assertDatabaseCount('departments', 0);
        $this->assertDatabaseCount('projects', 0);
        $this->assertDatabaseHas('business_units', ['code' => 'SALT']);
    }

    #[TestWith([null, 'secret-password'], 'missing email')]
    #[TestWith(['admin@example.com', null], 'missing password')]
    public function test_does_not_create_administrator_when_credentials_are_missing(?string $email, ?string $password): void
    {
        config(['app.admin_email' => $email, 'app.admin_password' => $password]);

        $this->seed();

        $this->assertDatabaseCount('users', 0);
    }
}
