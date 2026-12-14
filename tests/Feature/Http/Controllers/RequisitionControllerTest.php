<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStage;
use App\Enums\CalculationMethod;
use App\Enums\RequisitionStatus;
use App\Enums\Role;
use App\Models\BankAccount;
use App\Models\BusinessUnit;
use App\Models\Department;
use App\Models\EquipmentLoan;
use App\Models\ExpenseRate;
use App\Models\ExpenseType;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleInspection;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RequisitionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get(route('requisitions.index'))->assertRedirect(route('login'));
    }

    public function test_forbids_users_without_the_create_requisitions_permission(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('requisitions.index'))
            ->assertForbidden();
    }

    public function test_a_requester_only_lists_their_own_requisitions_even_when_asking_for_all(): void
    {
        $requester = $this->userWithRole(Role::Requester);
        Requisition::factory()->for($requester, 'requester')->create([
            'number' => '001_SALT_CLIENTE',
            'approved_amount' => '1500.50',
        ]);
        Requisition::factory()->create();

        $this->actingAs($requester)
            ->get(route('requisitions.index', ['scope' => 'all']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('requisitions/index')
                ->where('scope', 'own')
                ->where('scopes', [['value' => 'own', 'label' => 'Mías']])
                ->has('requisitions.data', 1)
                ->where('requisitions.data.0.number', '001_SALT_CLIENTE')
                ->where('requisitions.data.0.status', 'draft')
                ->where('requisitions.data.0.status_label', 'Borrador')
                ->where('requisitions.data.0.total', '1500.50')
                ->has('formOptions.bankAccounts', 1)
            );
    }

    public function test_the_list_and_the_detail_tell_a_non_deductible_requisition(): void
    {
        $requester = $this->userWithRole(Role::Requester);
        $requisition = Requisition::factory()->for($requester, 'requester')->nonDeductible()->create();

        $this->actingAs($requester)
            ->get(route('requisitions.index'))
            ->assertInertia(fn (Assert $page) => $page->where('requisitions.data.0.is_deductible', false));

        $this->actingAs($requester)
            ->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page->where('requisition.is_deductible', false));
    }

    public function test_managers_and_administrators_list_every_requisition_by_default(): void
    {
        Requisition::factory()->for(User::factory()->create(['name' => 'Daniel Herrera']), 'requester')->create();
        Requisition::factory()->create();

        foreach ([$this->userWithRole(Role::Manager), $this->userWithRole(Role::Admin)] as $viewer) {
            $this->actingAs($viewer)
                ->get(route('requisitions.index'))
                ->assertInertia(fn (Assert $page) => $page
                    ->where('scope', 'all')
                    ->has('requisitions.data', 2)
                    ->where('requisitions.data.1.requester', 'Daniel Herrera')
                );
        }
    }

    public function test_whoever_sees_every_requisition_only_gets_mine_once_they_have_one(): void
    {
        $admin = $this->userWithRole(Role::Admin);
        Requisition::factory()->create();

        $this->actingAs($admin)
            ->get(route('requisitions.index', ['scope' => 'own']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('scope', 'all')
                ->where('scopes', [['value' => 'all', 'label' => 'Todas']])
                ->has('requisitions.data', 1)
            );

        Requisition::factory()->for($admin, 'requester')->create();

        $this->actingAs($admin)
            ->get(route('requisitions.index', ['scope' => 'own']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('scope', 'own')
                ->where('scopes', [['value' => 'all', 'label' => 'Todas'], ['value' => 'own', 'label' => 'Mías']])
                ->has('requisitions.data', 1)
            );
    }

    public function test_a_coordinator_lists_every_requisition_by_default_and_can_list_only_their_own(): void
    {
        $coordinator = $this->userWithRole(Role::Coordinator);
        $ownRequisition = Requisition::factory()->for($coordinator, 'requester')->create();
        Requisition::factory()->create();

        $this->actingAs($coordinator)
            ->get(route('requisitions.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('scope', 'all')
                ->where('scopes', [['value' => 'all', 'label' => 'Todas'], ['value' => 'own', 'label' => 'Mías']])
                ->has('requisitions.data', 2)
            );

        $this->actingAs($coordinator)
            ->get(route('requisitions.index', ['scope' => 'own']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('scope', 'own')
                ->has('requisitions.data', 1)
                ->where('requisitions.data.0.number', $ownRequisition->number)
            );
    }

    #[TestWith(['009_SALT'])]
    #[TestWith(['termográfica'])]
    #[TestWith(['Aceros del Norte'])]
    #[TestWith(['Daniel Herrera'])]
    public function test_the_list_finds_requisitions_by_folio_service_project_or_requester(string $search): void
    {
        $match = Requisition::factory()
            ->for(User::factory()->create(['name' => 'Daniel Herrera Ortiz']), 'requester')
            ->for(Project::factory()->create(['name' => 'Aceros del Norte']))
            ->create(['number' => '009_SALT_ACEROS', 'service_description' => 'Inspección termográfica de tableros.']);
        Requisition::factory()->create(['number' => '010_SALT_OTRO', 'service_description' => 'Cambio de rodamientos.']);

        $this->actingAs($this->userWithRole(Role::Manager))
            ->get(route('requisitions.index', ['search' => $search]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.search', $search)
                ->has('requisitions.data', 1)
                ->where('requisitions.data.0.id', $match->id)
            );
    }

    public function test_searching_does_not_show_a_requester_the_requisitions_of_others(): void
    {
        Requisition::factory()->create(['number' => '009_SALT_ACEROS']);

        $this->actingAs($this->userWithRole(Role::Requester))
            ->get(route('requisitions.index', ['scope' => 'all', 'search' => '009_SALT']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('requisitions.data', 0)
                ->where('statuses', fn (Collection $statuses): bool => $statuses->sum('count') === 0)
            );
    }

    public function test_the_list_filters_by_status_and_counts_every_status_of_the_scope(): void
    {
        $submitted = Requisition::factory()->create(['status' => RequisitionStatus::Submitted]);
        Requisition::factory()->count(2)->create(['status' => RequisitionStatus::Draft]);
        $manager = $this->userWithRole(Role::Manager);

        $this->actingAs($manager)
            ->get(route('requisitions.index', ['status' => 'submitted']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.status', 'submitted')
                ->has('requisitions.data', 1)
                ->where('requisitions.data.0.id', $submitted->id)
                ->where('statuses.0', ['value' => 'draft', 'label' => 'Borrador', 'count' => 2])
                ->where('statuses.1', ['value' => 'submitted', 'label' => 'Enviada', 'count' => 1])
            );

        $this->actingAs($manager)
            ->get(route('requisitions.index', ['status' => 'unknown']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.status', null)
                ->has('requisitions.data', 3)
            );
    }

    public function test_the_list_filters_by_project_type_and_trip_dates_and_counts_with_them(): void
    {
        $project = Project::factory()->create();
        $inDecember = Requisition::factory()->for($project)->create(['starts_on' => '2026-12-10', 'ends_on' => '2026-12-12', 'status' => RequisitionStatus::Submitted]);
        $intoDecember = Requisition::factory()->for($project)->create(['starts_on' => '2026-11-28', 'ends_on' => '2026-12-02']);
        Requisition::factory()->for($project)->create(['starts_on' => '2026-11-01', 'ends_on' => '2026-11-05']);
        Requisition::factory()->for($project)->nonDeductible()->create(['starts_on' => '2026-12-10', 'ends_on' => '2026-12-12']);
        Requisition::factory()->create(['starts_on' => '2026-12-10', 'ends_on' => '2026-12-12']);

        $this->actingAs($this->userWithRole(Role::Manager))
            ->get(route('requisitions.index', ['project' => $project->id, 'type' => 'deductible', 'from' => '2026-12-01', 'to' => '2026-12-31']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.project', $project->id)
                ->where('filters.type', 'deductible')
                ->where('filters.from', '2026-12-01')
                ->where('filters.to', '2026-12-31')
                ->where('requisitions.data', fn (Collection $requisitions): bool => $requisitions->pluck('id')->sort()->values()->all() === [$inDecember->id, $intoDecember->id])
                ->where('statuses.0.count', 1)
                ->where('statuses.1.count', 1)
            );
    }

    public function test_the_list_finds_the_non_deductible_requisitions(): void
    {
        $nonDeductible = Requisition::factory()->nonDeductible()->create();
        Requisition::factory()->create();

        $this->actingAs($this->userWithRole(Role::Manager))
            ->get(route('requisitions.index', ['type' => 'nc']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('requisitions.data', 1)
                ->where('requisitions.data.0.id', $nonDeductible->id)
            );
    }

    #[TestWith(['requester'])]
    #[TestWith(['business_unit'])]
    #[TestWith(['department'])]
    public function test_whoever_sees_every_requisition_filters_by_requester_business_unit_or_department(string $filter): void
    {
        $match = Requisition::factory()->create();
        Requisition::factory()->create();
        $value = match ($filter) {
            'requester' => $match->requester_id,
            'business_unit' => $match->business_unit_id,
            'department' => $match->department_id,
        };

        $this->actingAs($this->userWithRole(Role::Coordinator))
            ->get(route('requisitions.index', [$filter => $value]))
            ->assertInertia(fn (Assert $page) => $page
                ->where("filters.{$filter}", $value)
                ->has('requisitions.data', 1)
                ->where('requisitions.data.0.id', $match->id)
            );
    }

    public function test_the_filters_of_every_requisition_do_not_apply_to_mine(): void
    {
        $requester = $this->userWithRole(Role::Requester);
        Requisition::factory()->for($requester, 'requester')->create();

        $this->actingAs($requester)
            ->get(route('requisitions.index', ['requester' => 9999, 'business_unit' => 9999, 'department' => 9999]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.requester', null)
                ->where('filters.business_unit', null)
                ->where('filters.department', null)
                ->has('requisitions.data', 1)
                ->where('filterOptions.requesters', [])
                ->where('filterOptions.businessUnits', [])
                ->where('filterOptions.departments', [])
            );
    }

    public function test_ignores_filters_it_does_not_understand(): void
    {
        Requisition::factory()->count(2)->create();

        $this->actingAs($this->userWithRole(Role::Manager))
            ->get(route('requisitions.index', ['project' => 'abc', 'type' => 'otro', 'from' => '2026-02-31', 'to' => 'mañana']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.project', null)
                ->where('filters.type', null)
                ->where('filters.from', null)
                ->where('filters.to', null)
                ->has('requisitions.data', 2)
            );
    }

    public function test_the_filters_offer_only_what_the_requisitions_of_the_scope_use(): void
    {
        $requester = $this->userWithRole(Role::Requester, ['name' => 'Valeria Soto']);
        $ownProject = Project::factory()->create(['code' => 'ACEROS', 'name' => 'Aceros del Norte']);
        Requisition::factory()->for($requester, 'requester')->for($ownProject)->create();
        $other = Requisition::factory()->for(User::factory()->create(['name' => 'Daniel Herrera']), 'requester')->create();

        $this->actingAs($requester)
            ->get(route('requisitions.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filterOptions.projects', [['id' => $ownProject->id, 'code' => 'ACEROS', 'name' => 'Aceros del Norte']])
            );

        $this->actingAs($this->userWithRole(Role::Manager))
            ->get(route('requisitions.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('filterOptions.projects', 2)
                ->where('filterOptions.requesters', [
                    ['id' => $other->requester_id, 'name' => 'Daniel Herrera'],
                    ['id' => $requester->id, 'name' => 'Valeria Soto'],
                ])
                ->has('filterOptions.departments', 2)
                ->has('filterOptions.businessUnits', 2)
            );
    }

    public function test_the_business_unit_filter_is_offered_only_with_more_than_one(): void
    {
        $businessUnit = BusinessUnit::factory()->create();
        Requisition::factory()->count(2)->for($businessUnit)->create();

        $this->actingAs($this->userWithRole(Role::Manager))
            ->get(route('requisitions.index'))
            ->assertInertia(fn (Assert $page) => $page->where('filterOptions.businessUnits', []));
    }

    public function test_the_pages_of_the_list_keep_the_filters(): void
    {
        $oldest = Requisition::factory()->create(['status' => RequisitionStatus::Submitted]);
        Requisition::factory()->count(25)->create(['status' => RequisitionStatus::Submitted]);
        Requisition::factory()->create(['status' => RequisitionStatus::Draft]);
        $manager = $this->userWithRole(Role::Manager);

        $nextPage = $this->actingAs($manager)
            ->get(route('requisitions.index', ['status' => 'submitted']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('requisitions.data', 25)
                ->where('requisitions.total', 26)
            )
            ->inertiaProps('requisitions.next_page_url');

        $this->assertIsString($nextPage);

        $this->actingAs($manager)
            ->get($nextPage)
            ->assertInertia(fn (Assert $page) => $page
                ->has('requisitions.data', 1)
                ->where('requisitions.data.0.id', $oldest->id)
            );
    }

    public function test_the_new_requisition_dialog_offers_only_the_active_bank_accounts_of_the_requester(): void
    {
        $requester = $this->userWithRole(Role::Requester);
        $bankAccount = BankAccount::factory()->for($requester)->create(['bank_name' => 'BBVA', 'account_number' => '002010077777777771']);
        BankAccount::factory()->for($requester)->create(['is_active' => false]);
        BankAccount::factory()->create();

        $this->actingAs($requester)
            ->get(route('requisitions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('formOptions.bankAccounts', 1)
                ->where('formOptions.bankAccounts.0', ['id' => $bankAccount->id, 'label' => 'BBVA ••••7771'])
                ->has('formOptions.businessUnits')
                ->has('formOptions.projects')
                ->has('formOptions.departments')
            );
    }

    public function test_creates_a_draft_with_the_next_folio(): void
    {
        $requester = $this->userWithRole(Role::Requester);
        $bankAccount = BankAccount::factory()->for($requester)->create();
        Requisition::factory()->create(['sequence' => 88])->delete();

        $response = $this->actingAs($requester)->post(route('requisitions.store'), $this->validPayload($bankAccount));

        $requisition = Requisition::query()->where('requester_id', $requester->id)->sole();
        $response->assertSessionHasNoErrors()
            ->assertRedirect(route('requisitions.show', $requisition))
            ->assertInertiaFlash('toast.message', 'Se creó el borrador 089_SALT_CLIENTE.');

        $this->assertSame('089_SALT_CLIENTE', $requisition->number);
        $this->assertSame(89, $requisition->sequence);
        $this->assertSame(RequisitionStatus::Draft, $requisition->status);
        $this->assertSame(today()->toDateString(), $requisition->requested_on->toDateString());
        $this->assertSame('0.00', $requisition->approved_amount);
        $this->assertSame('Revisión de equipo en planta', $requisition->service_description);
    }

    public function test_keeps_the_vehicle_of_the_trip_even_without_fuel_and_it_can_be_taken_off(): void
    {
        $requester = $this->userWithRole(Role::Requester);
        $bankAccount = BankAccount::factory()->for($requester)->create();
        $vehicle = Vehicle::factory()->create();
        $payload = [...$this->validPayload($bankAccount), 'vehicle_id' => (string) $vehicle->id];

        $this->actingAs($requester)->post(route('requisitions.store'), $payload)->assertSessionHasNoErrors();

        $requisition = Requisition::query()->sole();
        $this->assertSame([$vehicle->id], $requisition->inspectableVehicles()->modelKeys());

        $this->actingAs($requester)
            ->put(route('requisitions.update', $requisition), [...$payload, 'vehicle_id' => null])
            ->assertSessionHasNoErrors();

        $this->assertNull($requisition->refresh()->vehicle_id);
    }

    public function test_a_draft_is_deductible_unless_marked_otherwise(): void
    {
        $requester = $this->userWithRole(Role::Requester);
        $bankAccount = BankAccount::factory()->for($requester)->create();

        $this->actingAs($requester)->post(route('requisitions.store'), $this->validPayload($bankAccount))->assertSessionHasNoErrors();

        $this->assertTrue(Requisition::query()->sole()->is_deductible);
    }

    public function test_creates_a_non_deductible_draft_without_a_vehicle(): void
    {
        $requester = $this->userWithRole(Role::Requester);
        $bankAccount = BankAccount::factory()->for($requester)->create();
        $vehicle = Vehicle::factory()->create();

        $this->actingAs($requester)
            ->post(route('requisitions.store'), [...$this->validPayload($bankAccount), 'is_deductible' => '0', 'vehicle_id' => (string) $vehicle->id])
            ->assertSessionHasNoErrors();

        $requisition = Requisition::query()->sole();
        $this->assertFalse($requisition->is_deductible);
        $this->assertNull($requisition->vehicle_id);
    }

    public function test_turning_a_draft_into_non_deductible_drops_its_vehicle(): void
    {
        $requester = $this->userWithRole(Role::Requester);
        $bankAccount = BankAccount::factory()->for($requester)->create();
        $vehicle = Vehicle::factory()->create();
        $payload = [...$this->validPayload($bankAccount), 'vehicle_id' => (string) $vehicle->id];
        $this->actingAs($requester)->post(route('requisitions.store'), $payload)->assertSessionHasNoErrors();
        $requisition = Requisition::query()->sole();

        $this->actingAs($requester)
            ->put(route('requisitions.update', $requisition), [...$payload, 'is_deductible' => '0'])
            ->assertSessionHasNoErrors();

        $requisition->refresh();
        $this->assertFalse($requisition->is_deductible);
        $this->assertNull($requisition->vehicle_id);
    }

    public function test_turning_a_draft_into_non_deductible_drops_the_pending_check_of_its_vehicle(): void
    {
        $requester = $this->userWithRole(Role::Requester);
        $bankAccount = BankAccount::factory()->for($requester)->create();
        $vehicle = Vehicle::factory()->create();
        $payload = [...$this->validPayload($bankAccount), 'vehicle_id' => (string) $vehicle->id];
        $this->actingAs($requester)->post(route('requisitions.store'), $payload)->assertSessionHasNoErrors();
        $requisition = Requisition::query()->sole();
        $inspection = VehicleInspection::factory()->for($requisition)->for($vehicle)->create();

        $this->actingAs($requester)
            ->put(route('requisitions.update', $requisition), [...$payload, 'is_deductible' => '0'])
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($inspection);
        $this->assertNull($requisition->refresh()->vehicle_id);
    }

    public function test_a_draft_whose_vehicle_was_already_checked_cannot_become_non_deductible(): void
    {
        $requester = $this->userWithRole(Role::Requester);
        $bankAccount = BankAccount::factory()->for($requester)->create();
        $vehicle = Vehicle::factory()->create();
        $payload = [...$this->validPayload($bankAccount), 'vehicle_id' => (string) $vehicle->id];
        $this->actingAs($requester)->post(route('requisitions.store'), $payload)->assertSessionHasNoErrors();
        $requisition = Requisition::query()->sole();
        $inspection = VehicleInspection::factory()->for($requisition)->for($vehicle)->withAllPoints()->create();

        $this->actingAs($requester)
            ->put(route('requisitions.update', $requisition), [...$payload, 'is_deductible' => '0'])
            ->assertSessionHasErrors(['is_deductible' => 'El vehículo ya se revisó para este viaje; haz la NC en una requisición aparte.']);

        $this->assertModelExists($inspection);
        $this->assertSame($vehicle->id, $requisition->refresh()->vehicle_id);
    }

    #[TestWith(['fuel', 'Quita las partidas de gasolina antes de marcarla como NC.'])]
    #[TestWith(['equipment', 'Pide a quien administra los equipos que los quite antes de marcarla como NC.'])]
    public function test_a_draft_with_fuel_or_equipment_cannot_become_non_deductible(string $whatItTakes, string $message): void
    {
        $requester = $this->userWithRole(Role::Requester);
        $bankAccount = BankAccount::factory()->for($requester)->create();
        $this->actingAs($requester)->post(route('requisitions.store'), $this->validPayload($bankAccount))->assertSessionHasNoErrors();
        $requisition = Requisition::query()->sole();

        if ($whatItTakes === 'fuel') {
            RequisitionItem::factory()->for($requisition)->create(['vehicle_id' => Vehicle::factory()]);
        } else {
            EquipmentLoan::factory()->for($requisition)->create();
        }

        $this->actingAs($requester)
            ->put(route('requisitions.update', $requisition), [...$this->validPayload($bankAccount), 'is_deductible' => '0'])
            ->assertSessionHasErrors(['is_deductible' => $message]);

        $this->assertTrue($requisition->refresh()->is_deductible);
    }

    /**
     * @param  array<string, string>  $overrides
     */
    #[DataProvider('invalidRequisitions')]
    public function test_rejects_invalid_trip_data(array $overrides, string $field, string $message): void
    {
        $requester = $this->userWithRole(Role::Requester);
        $bankAccount = BankAccount::factory()->for($requester)->create();

        $this->actingAs($requester)
            ->post(route('requisitions.store'), [...$this->validPayload($bankAccount), ...$overrides])
            ->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseCount('requisitions', 0);
    }

    /**
     * @return array<string, array{array<string, string>, string, string}>
     */
    public static function invalidRequisitions(): array
    {
        return [
            'missing business unit' => [['business_unit_id' => ''], 'business_unit_id', 'Elige la unidad de negocio.'],
            'unknown project' => [['project_id' => '999'], 'project_id', 'Elige un proyecto de la lista.'],
            'missing description' => [['service_description' => ''], 'service_description', 'Describe el servicio.'],
            'ends before it starts' => [['starts_on' => '2026-12-10', 'ends_on' => '2026-12-09'], 'ends_on', 'La fecha de fin no puede ser anterior a la de inicio.'],
            'missing whether it is deductible' => [['is_deductible' => ''], 'is_deductible', 'Elige si la requisición es comprobable.'],
            'deductible is not yes or no' => [['is_deductible' => 'maybe'], 'is_deductible', 'Elige si la requisición es comprobable.'],
        ];
    }

    public function test_rejects_a_bank_account_that_is_not_an_active_account_of_the_requester(): void
    {
        $requester = $this->userWithRole(Role::Requester);
        $inactiveAccount = BankAccount::factory()->for($requester)->create(['is_active' => false]);
        $someoneElsesAccount = BankAccount::factory()->create();

        foreach ([$inactiveAccount, $someoneElsesAccount] as $bankAccount) {
            $this->actingAs($requester)
                ->post(route('requisitions.store'), $this->validPayload($bankAccount))
                ->assertSessionHasErrors(['bank_account_id' => 'Elige una de las cuentas activas del solicitante.']);
        }

        $this->assertDatabaseCount('requisitions', 0);
    }

    public function test_the_requester_sees_their_draft_and_can_edit_it(): void
    {
        $requester = $this->userWithRole(Role::Requester);
        $requisition = Requisition::factory()->for($requester, 'requester')->nonDeductible()->create();

        $this->actingAs($requester)
            ->get(route('requisitions.show', $requisition))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('requisitions/show')
                ->where('requisition.number', $requisition->number)
                ->where('can.update', true)
                ->where('can.delete', true)
                ->where('editForm.values.id', $requisition->id)
                ->where('editForm.values.sequence', $requisition->sequence)
                ->where('editForm.values.is_deductible', false)
                ->has('editForm.options.bankAccounts', 1)
            );
    }

    public function test_the_draft_offers_requestable_expense_types_with_their_rates_in_force_and_the_active_vehicles(): void
    {
        $requester = $this->userWithRole(Role::Requester);
        $requisition = Requisition::factory()->for($requester, 'requester')->create([
            'requested_on' => today(),
            'starts_on' => today()->addDays(3),
            'ends_on' => today()->addDays(5),
        ]);
        $notRequestable = ExpenseType::factory()->create(['is_requestable' => false]);
        RequisitionItem::factory()->for($requisition)->for($notRequestable)->create(['amount' => '340.00']);
        $meals = ExpenseType::factory()->create(['name' => 'Comida', 'calculation_method' => CalculationMethod::PerPersonMeals]);
        ExpenseRate::factory()->for($meals)->create(['name' => 'Comida o cena', 'amount' => '170.00', 'valid_from' => today()->subMonth(), 'valid_until' => null]);
        ExpenseRate::factory()->for($meals)->create(['name' => 'Tarifa anterior', 'valid_from' => today()->subYear(), 'valid_until' => today()->subDay()]);
        ExpenseRate::factory()->for($meals)->create(['name' => 'Tarifa futura', 'valid_from' => today()->addMonth()]);
        Vehicle::factory()->create(['model' => 'Nissan Versa']);
        Vehicle::factory()->inactive()->create();

        $this->actingAs($requester)
            ->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->has('items', 1)
                ->where('items.0.amount', '340.00')
                ->has('itemForm.expenseTypes', 1)
                ->where('itemForm.expenseTypes.0.name', 'Comida')
                ->where('itemForm.expenseTypes.0.calculation_method', 'per_person_meals')
                ->has('itemForm.expenseTypes.0.rates', 1)
                ->where('itemForm.expenseTypes.0.rates.0.amount', '170.00')
                ->has('itemForm.vehicles', 1)
                ->where('itemForm.vehicles.0.model', 'Nissan Versa')
                ->where('itemForm.tripDays', 3)
            );
    }

    public function test_a_non_deductible_draft_does_not_offer_fuel(): void
    {
        $requester = $this->userWithRole(Role::Requester);
        $requisition = Requisition::factory()->for($requester, 'requester')->nonDeductible()->create();
        ExpenseType::factory()->create(['code' => 'fuel', 'calculation_method' => CalculationMethod::FuelByDistance, 'sort_order' => 1]);
        ExpenseType::factory()->create(['code' => 'meals', 'calculation_method' => CalculationMethod::PerPersonMeals, 'sort_order' => 2]);

        $this->actingAs($requester)
            ->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->has('itemForm.expenseTypes', 1)
                ->where('itemForm.expenseTypes.0.code', 'meals')
            );
    }

    public function test_any_coordinator_and_a_manager_can_see_it_but_not_edit_it(): void
    {
        $coordinator = $this->userWithRole(Role::Coordinator);
        $requester = $this->userWithRole(Role::Requester);
        $requisition = Requisition::factory()->for($requester, 'requester')->create(['status' => RequisitionStatus::Rejected]);
        $requisition->approvals()->create([
            'approver_id' => $coordinator->id,
            'stage' => ApprovalStage::Coordinator,
            'decision' => ApprovalDecision::Rejected,
            'comments' => 'El cliente movió la visita.',
            'decided_at' => now(),
        ]);

        foreach ([$coordinator, $this->userWithRole(Role::Manager)] as $viewer) {
            $this->actingAs($viewer)
                ->get(route('requisitions.show', $requisition))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('can.update', false)
                    ->where('can.delete', false)
                    ->where('editForm', null)
                    ->where('itemForm', null)
                    ->where('approvals.0.stage', 'Coordinador')
                    ->where('approvals.0.decision', 'rejected')
                    ->where('approvals.0.decision_label', 'Rechazó')
                    ->where('approvals.0.comments', 'El cliente movió la visita.')
                );
        }
    }

    public function test_the_expense_report_is_due_at_the_end_of_the_month_the_trip_ends(): void
    {
        $requester = $this->userWithRole(Role::Requester);
        $requisition = Requisition::factory()->for($requester, 'requester')->create([
            'status' => RequisitionStatus::AdvanceReceived,
            'starts_on' => '2026-11-24',
            'ends_on' => '2026-11-27',
        ]);

        $this->travelTo('2026-11-30 18:00:00');
        $this->actingAs($requester)->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->where('requisition.expense_report_due_on', '2026-11-30')
                ->where('requisition.is_expense_report_late', false)
            );

        $this->travelTo('2026-12-01 08:00:00');
        $this->actingAs($requester)->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page->where('requisition.is_expense_report_late', true));

        $requisition->update(['status' => RequisitionStatus::Closed]);
        $this->actingAs($requester)->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->where('requisition.expense_report_due_on', null)
                ->where('requisition.is_expense_report_late', false)
            );
    }

    public function test_an_authorized_requisition_shows_its_deposits_and_only_the_requester_can_register_one(): void
    {
        $coordinator = $this->userWithRole(Role::Coordinator);
        $requester = $this->userWithRole(Role::Requester);
        $requisition = Requisition::factory()->for($requester, 'requester')->create([
            'status' => RequisitionStatus::AdvanceReceived,
            'approved_amount' => '3000.00',
        ]);
        $deposit = Payment::factory()->for($requisition)->create([
            'paid_on' => '2026-11-20',
            'amount' => '2000.00',
            'reference' => '0012345',
            'proof_path' => 'payments/1/transferencia.pdf',
        ]);
        $deposit->approvals()->create([
            'approver_id' => $requester->id,
            'stage' => ApprovalStage::DepositConfirmation,
            'decision' => ApprovalDecision::Confirmed,
            'decided_at' => now(),
        ]);

        $this->actingAs($requester)
            ->get(route('requisitions.show', $requisition))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('requisition.deposited', '2000.00')
                ->where('deposits', [[
                    'id' => $deposit->id,
                    'paid_on' => '2026-11-20',
                    'amount' => '2000.00',
                    'payment_method' => 'transfer',
                    'payment_method_label' => 'Transferencia',
                    'reference' => '0012345',
                    'has_proof' => true,
                ]])
                ->where('approvals.0.stage', 'Confirmación del depósito')
                ->where('approvals.0.decision_label', 'Confirmó el depósito')
                ->where('can.registerDeposit', true)
                ->where('paymentMethods', [['value' => 'transfer', 'label' => 'Transferencia'], ['value' => 'card', 'label' => 'Depósito a tarjeta']])
                ->where('can.createExpenseReport', true)
                ->has('expenseReports', 0)
            );

        $this->actingAs($coordinator)
            ->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->has('deposits', 1)
                ->where('can.registerDeposit', false)
                ->where('paymentMethods', null)
                ->where('can.createExpenseReport', false)
            );
    }

    public function test_other_requesters_cannot_see_it(): void
    {
        $requisition = Requisition::factory()->create();

        $this->actingAs($this->userWithRole(Role::Requester))
            ->get(route('requisitions.show', $requisition))
            ->assertForbidden();
    }

    public function test_updates_a_draft_and_its_folio_keeps_the_consecutive(): void
    {
        $requester = $this->userWithRole(Role::Requester);
        $bankAccount = BankAccount::factory()->for($requester)->create();
        $requisition = Requisition::factory()->for($requester, 'requester')->for($bankAccount)->create(['sequence' => 89]);

        $this->actingAs($requester)
            ->put(route('requisitions.update', $requisition), [
                ...$this->validPayload($bankAccount),
                'project_id' => (string) Project::factory()->create(['code' => 'OTRO'])->id,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('requisitions.show', $requisition));

        $this->assertSame('089_SALT_OTRO', $requisition->refresh()->number);
    }

    public function test_a_sent_requisition_or_someone_elses_draft_cannot_be_changed_or_deleted(): void
    {
        $requester = $this->userWithRole(Role::Requester);
        $bankAccount = BankAccount::factory()->for($requester)->create();
        $submitted = Requisition::factory()->for($requester, 'requester')->for($bankAccount)->create(['status' => RequisitionStatus::Submitted]);
        $someoneElsesDraft = Requisition::factory()->create();

        $this->actingAs($requester)
            ->get(route('requisitions.show', $submitted))
            ->assertInertia(fn (Assert $page) => $page->where('editForm', null));

        foreach ([$submitted, $someoneElsesDraft] as $requisition) {
            $this->actingAs($requester)->put(route('requisitions.update', $requisition), $this->validPayload($bankAccount))->assertForbidden();
            $this->actingAs($requester)->delete(route('requisitions.destroy', $requisition))->assertForbidden();
            $this->assertNotSoftDeleted($requisition);
        }
    }

    public function test_deletes_a_draft_without_freeing_its_folio(): void
    {
        $requester = $this->userWithRole(Role::Requester);
        $requisition = Requisition::factory()->for($requester, 'requester')->create();

        $this->actingAs($requester)
            ->delete(route('requisitions.destroy', $requisition))
            ->assertRedirect(route('requisitions.index'))
            ->assertInertiaFlash('toast.type', 'success');

        $this->assertSoftDeleted($requisition);
    }

    /**
     * @return array<string, string>
     */
    private function validPayload(BankAccount $bankAccount): array
    {
        return [
            'business_unit_id' => (string) BusinessUnit::query()->firstOrCreate(['code' => 'SALT'], ['name' => 'Saltillo'])->id,
            'project_id' => (string) Project::query()->firstOrCreate(['code' => 'CLIENTE'], ['name' => 'Cliente'])->id,
            'department_id' => (string) Department::factory()->create()->id,
            'bank_account_id' => (string) $bankAccount->id,
            'service_description' => 'Revisión de equipo en planta',
            'starts_on' => '2026-12-07',
            'ends_on' => '2026-12-09',
            'is_deductible' => '1',
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function test_not_even_the_administrator_edits_sends_or_deletes_a_requisition_that_is_no_longer_a_draft(): void
    {
        $admin = $this->userWithRole(Role::Admin);
        $requisition = Requisition::factory()->create(['status' => RequisitionStatus::AdvanceReceived]);
        RequisitionItem::factory()->for($requisition)->create();

        $this->actingAs($admin)
            ->get(route('requisitions.show', $requisition))
            ->assertInertia(fn (Assert $page) => $page
                ->where('can.update', false)
                ->where('can.delete', false)
                ->where('can.cancel', false));

        $this->post(route('requisitions.submission.store', $requisition), ['terms' => true])->assertForbidden();
        $this->delete(route('requisitions.destroy', $requisition))->assertForbidden();

        $this->assertSame(RequisitionStatus::AdvanceReceived, $requisition->refresh()->status);
        $this->assertNotSoftDeleted($requisition);
    }

    private function userWithRole(Role $role, array $attributes = []): User
    {
        $this->seed(RolePermissionSeeder::class);

        return User::factory()->create($attributes)->assignRole($role);
    }
}
