<?php

namespace App\Http\Controllers;

use App\Actions\Requisitions\CreateRequisition;
use App\Actions\Requisitions\UpdateRequisition;
use App\Enums\RequisitionScope;
use App\Http\Requests\StoreRequisitionRequest;
use App\Http\Requests\UpdateRequisitionRequest;
use App\Models\BankAccount;
use App\Models\BusinessUnit;
use App\Models\Department;
use App\Models\Project;
use App\Models\Requisition;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RequisitionController extends Controller
{
    /**
     * The requisitions in the chosen scope, newest first, and the options of the "new requisition" dialog.
     * A scope the user cannot use falls back to their default one, so nothing outside the policy is listed.
     */
    public function index(Request $request, #[CurrentUser] User $user): Response
    {
        $scopes = RequisitionScope::availableFor($user);
        $scope = RequisitionScope::tryFrom($request->string('scope')->toString());

        if (! in_array($scope, $scopes, true)) {
            $scope = $scopes[0];
        }

        $query = Requisition::query()->with(['project:id,code,name', 'requester:id,name']);

        match ($scope) {
            RequisitionScope::Own => $query->whereBelongsTo($user, 'requester'),
            RequisitionScope::Team => $query->whereRelation('requester', 'coordinator_id', $user->id),
            RequisitionScope::All => $query,
        };

        return Inertia::render('requisitions/index', [
            'requisitions' => $query
                ->latest('id')
                ->get()
                ->map(fn (Requisition $requisition): array => [
                    'id' => $requisition->id,
                    'number' => $requisition->number,
                    'status' => $requisition->status->value,
                    'status_label' => $requisition->status->label(),
                    'requester' => $requisition->requester?->name,
                    'project' => $requisition->project?->only(['code', 'name']),
                    'service_description' => $requisition->service_description,
                    'starts_on' => $requisition->starts_on->toDateString(),
                    'ends_on' => $requisition->ends_on->toDateString(),
                    'total' => $requisition->approved_amount,
                ]),
            'scope' => $scope->value,
            'scopes' => array_map(
                fn (RequisitionScope $option): array => ['value' => $option->value, 'label' => $option->label()],
                $scopes,
            ),
            'formOptions' => $this->formOptions($user),
        ]);
    }

    /**
     * Save a new draft with the next folio and open it.
     */
    public function store(StoreRequisitionRequest $request, #[CurrentUser] User $user, CreateRequisition $createRequisition): RedirectResponse
    {
        $requisition = $createRequisition->handle($user, $request->requisitionAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Se creó el borrador {$requisition->number}."]);

        return to_route('requisitions.show', $requisition);
    }

    /**
     * A requisition with its trip data, what the signed-in user can do with it and, when they can
     * change it, what the edit dialog needs.
     */
    public function show(Requisition $requisition): Response
    {
        Gate::authorize('view', $requisition);

        $canUpdate = Gate::allows('update', $requisition);

        $requisition->load(['requester:id,name', 'businessUnit:id,code,name', 'project:id,code,name', 'department:id,name', 'bankAccount']);

        return Inertia::render('requisitions/show', [
            'requisition' => [
                'id' => $requisition->id,
                'number' => $requisition->number,
                'status' => $requisition->status->value,
                'status_label' => $requisition->status->label(),
                'requester' => $requisition->requester?->name,
                'business_unit' => $requisition->businessUnit?->only(['code', 'name']),
                'project' => $requisition->project?->only(['code', 'name']),
                'department' => $requisition->department?->name,
                'bank_account' => $requisition->bankAccount?->label(),
                'service_description' => $requisition->service_description,
                'requested_on' => $requisition->requested_on->toDateString(),
                'starts_on' => $requisition->starts_on->toDateString(),
                'ends_on' => $requisition->ends_on->toDateString(),
                'total' => $requisition->approved_amount,
            ],
            'can' => [
                'update' => $canUpdate,
                'delete' => Gate::allows('delete', $requisition),
            ],
            'editForm' => $canUpdate ? [
                'options' => $this->formOptions($requisition->requester()->firstOrFail()),
                'values' => [
                    'id' => $requisition->id,
                    'number' => $requisition->number,
                    'sequence' => $requisition->sequence,
                    'business_unit_id' => $requisition->business_unit_id,
                    'project_id' => $requisition->project_id,
                    'department_id' => $requisition->department_id,
                    'bank_account_id' => $requisition->bank_account_id,
                    'service_description' => $requisition->service_description,
                    'starts_on' => $requisition->starts_on->toDateString(),
                    'ends_on' => $requisition->ends_on->toDateString(),
                ],
            ] : null,
        ]);
    }

    /**
     * Save the trip data of a draft. UpdateRequisitionRequest checks the policy before validating.
     */
    public function update(UpdateRequisitionRequest $request, Requisition $requisition, UpdateRequisition $updateRequisition): RedirectResponse
    {
        $updateRequisition->handle($requisition, $request->requisitionAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Borrador actualizado.']);

        return to_route('requisitions.show', $requisition);
    }

    /**
     * Delete a draft. It is soft deleted, so its folio is not given to another requisition.
     */
    public function destroy(Requisition $requisition): RedirectResponse
    {
        Gate::authorize('delete', $requisition);

        $requisition->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => "Se eliminó el borrador {$requisition->number}."]);

        return to_route('requisitions.index');
    }

    /**
     * Catalogs for the form, and the active bank accounts of the requester for the deposit.
     *
     * @return array<string, mixed>
     */
    private function formOptions(User $requester): array
    {
        return [
            'businessUnits' => BusinessUnit::query()->orderBy('code')->get(['id', 'code', 'name']),
            'projects' => Project::query()->orderBy('code')->get(['id', 'code', 'name']),
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
            'bankAccounts' => $requester->bankAccounts()
                ->where('is_active', true)
                ->orderBy('bank_name')
                ->get()
                ->map(fn (BankAccount $bankAccount): array => [
                    'id' => $bankAccount->id,
                    'label' => $bankAccount->label(),
                ]),
        ];
    }
}
