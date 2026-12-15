<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\RequisitionStatus;
use App\Enums\Role;
use App\Models\Requisition;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserDeactivationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_forbids_users_without_the_manage_users_permission(): void
    {
        $manager = $this->userWithRole(Role::Manager);
        $enabledUser = $this->userWithRole(Role::Requester);
        $deactivatedUser = User::factory()->deactivated()->create();

        $this->actingAs($manager)->post(route('users.deactivation.store', $enabledUser))->assertForbidden();
        $this->actingAs($manager)->delete(route('users.deactivation.destroy', $deactivatedUser))->assertForbidden();

        $this->assertFalse($enabledUser->refresh()->isDeactivated());
        $this->assertTrue($deactivatedUser->refresh()->isDeactivated());
    }

    public function test_deactivates_a_user_with_history_and_keeps_it(): void
    {
        $user = $this->userWithRole(Role::Requester);
        $requisition = Requisition::factory()->for($user, 'requester')->create();
        $rememberTokenBefore = $user->remember_token;

        $this->actingAs($this->userWithRole(Role::Admin))
            ->post(route('users.deactivation.store', $user))
            ->assertRedirect(route('users.index'))
            ->assertInertiaFlash('toast.type', 'success');

        $user->refresh();
        $this->assertTrue($user->isDeactivated());
        $this->assertNotSame($rememberTokenBefore, $user->remember_token);
        $this->assertTrue($requisition->refresh()->requester->is($user));
    }

    public function test_activates_a_deactivated_user(): void
    {
        $user = User::factory()->deactivated()->create();

        $this->actingAs($this->userWithRole(Role::Admin))
            ->delete(route('users.deactivation.destroy', $user))
            ->assertRedirect(route('users.index'))
            ->assertInertiaFlash('toast.type', 'success');

        $this->assertFalse($user->refresh()->isDeactivated());
    }

    public function test_an_administrator_cannot_deactivate_their_own_account(): void
    {
        $admin = $this->userWithRole(Role::Admin);

        $this->actingAs($admin)
            ->post(route('users.deactivation.store', $admin))
            ->assertRedirect(route('users.index'))
            ->assertInertiaFlash('toast.message', 'No puedes desactivar tu propia cuenta.');

        $this->assertFalse($admin->refresh()->isDeactivated());
    }

    public function test_the_list_tells_who_is_deactivated_and_how_many_authorized_requisitions_are_not_closed(): void
    {
        $ana = User::factory()->create(['name' => 'Ana']);
        User::factory()->deactivated()->create(['name' => 'Beto']);

        foreach (RequisitionStatus::cases() as $status) {
            Requisition::factory()->for($ana, 'requester')->create(['status' => $status]);
        }

        $this->actingAs($this->userWithRole(Role::Admin, ['name' => 'Zoe']))
            ->get(route('users.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('users.0.name', 'Ana')
                ->where('users.0.is_deactivated', false)
                ->where('users.0.unsettled_requisitions_count', 2)
                ->where('users.1.name', 'Beto')
                ->where('users.1.is_deactivated', true)
                ->where('users.1.unsettled_requisitions_count', 0)
            );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function userWithRole(Role $role, array $attributes = []): User
    {
        $this->seed(RolePermissionSeeder::class);

        return User::factory()->create($attributes)->assignRole($role);
    }
}
