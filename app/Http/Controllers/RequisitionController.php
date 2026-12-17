<?php

namespace App\Http\Controllers;

use App\Enums\CalculationMethod;
use App\Enums\EquipmentCondition;
use App\Enums\FuelLevel;
use App\Enums\InspectionMoment;
use App\Enums\InspectionResult;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\RequisitionScope;
use App\Enums\RequisitionStatus;
use App\Enums\VehicleCheckPoint;
use App\Enums\VehicleShot;
use App\Http\Requests\StoreRequisitionRequest;
use App\Http\Requests\UpdateRequisitionRequest;
use App\Models\Approval;
use App\Models\BankAccount;
use App\Models\BusinessUnit;
use App\Models\Department;
use App\Models\ExpenseRate;
use App\Models\ExpenseReport;
use App\Models\ExpenseType;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleInspection;
use App\Models\VehicleInspectionItem;
use App\Models\VehicleInspectionShot;
use App\Models\VehicleItemCheck;
use App\Services\Equipment\ListRequisitionEquipment;
use App\Services\Requisitions\CalculateRequisitionSettlement;
use App\Services\Requisitions\CreateRequisition;
use App\Services\Requisitions\ListBookings;
use App\Services\Requisitions\RequisitionListFilters;
use App\Services\Requisitions\UpdateRequisition;
use App\Services\VehicleInspections\ListAssignedInspections;
use App\Services\VehicleInspections\ListPendingArrivals;
use Brick\Math\BigDecimal;
use Closure;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RequisitionController extends Controller
{
    public function __construct(private ListBookings $listBookings) {}

    /**
     * The requisitions in the chosen scope that match the search and the status, newest first, and the options of the
     * "new requisition" dialog. A scope the user cannot use falls back to their default one, so nothing outside the
     * policy is listed.
     */
    public function index(Request $request, #[CurrentUser] User $user, ListAssignedInspections $listAssignedInspections, ListPendingArrivals $listPendingArrivals): Response
    {
        $scopes = RequisitionScope::availableFor($user);
        $scope = RequisitionScope::tryFrom($request->string('scope')->toString());

        if (! in_array($scope, $scopes, true)) {
            $scope = $scopes[0];
        }

        $search = $request->string('search')->trim()->limit(100, '')->toString();
        $status = RequisitionStatus::tryFrom($request->string('status')->toString());
        $filters = RequisitionListFilters::fromRequest($request, $scope);
        $inScope = fn (Builder $query) => $query->when($scope === RequisitionScope::Own, fn (Builder $query) => $query->whereBelongsTo($user, 'requester'));

        $query = Requisition::query()
            ->tap($inScope)
            ->when($search !== '', fn (Builder $query) => $query->matching($search))
            ->tap($filters->apply(...));

        $statusCounts = (clone $query)->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('requisitions/index', [
            'requisitions' => $query
                ->with(['project:id,code,name', 'requester:id,name'])
                ->when($status, fn (Builder $query) => $query->where('status', $status))
                ->latest('id')
                ->paginate(self::PER_PAGE)
                ->appends($request->only(['scope', 'search', 'status', 'project', 'type', 'from', 'to', 'requester', 'business_unit', 'department']))
                ->through(fn (Requisition $requisition): array => [
                    'id' => $requisition->id,
                    'number' => $requisition->number,
                    'is_deductible' => $requisition->is_deductible,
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
            'filters' => ['search' => $search, 'status' => $status?->value, ...$filters->toArray()],
            'filterOptions' => $this->filterOptions($scope, $inScope),
            'statuses' => array_map(
                fn (RequisitionStatus $option): array => [
                    'value' => $option->value,
                    'label' => $option->label(),
                    'count' => (int) $statusCounts->get($option->value, 0),
                ],
                RequisitionStatus::cases(),
            ),
            'formOptions' => $this->formOptions($user),
            'assignedInspections' => $listAssignedInspections->handle($user),
            'pendingArrivals' => $listPendingArrivals->handle($user),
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
     * A requisition with its trip data, the deposits received, its approval history (deposit confirmations
     * included), what the signed-in user can do with it and, when they can change it, what the edit dialog needs.
     */
    public function show(Requisition $requisition, CalculateRequisitionSettlement $calculateSettlement, ListRequisitionEquipment $listEquipment): Response
    {
        Gate::authorize('view', $requisition);

        $canUpdate = Gate::allows('update', $requisition);
        $canAssignInspectors = $requisition->acceptsVehicleInspections() && Gate::allows('create', [VehicleInspection::class, $requisition]);
        $canChooseEquipment = $requisition->acceptsEquipment() && Gate::allows('chooseEquipment', $requisition);
        $canRegisterDeposit = $requisition->acceptsDeposits() && Gate::allows('registerDeposit', $requisition);
        $isClosed = $requisition->status === RequisitionStatus::Closed;
        $hasSettlement = $requisition->acceptsExpenseReports() || $isClosed;
        $settlementBlocker = $hasSettlement ? $requisition->settlementBlocker() : null;
        $settlement = $hasSettlement ? $calculateSettlement->handle($requisition) : null;
        $canRegisterRefund = $settlement !== null
            && $settlementBlocker === null
            && BigDecimal::of($settlement['pending_balance'])->isPositive()
            && Gate::allows('registerRefund', $requisition);

        $requisition->load(['requester:id,name', 'businessUnit:id,code,name', 'project:id,code,name', 'department:id,name', 'bankAccount']);

        return Inertia::render('requisitions/show', [
            'requisition' => [
                'id' => $requisition->id,
                'number' => $requisition->number,
                'is_deductible' => $requisition->is_deductible,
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
                'deposited' => $requisition->depositedAmount(),
                'expense_report_due_on' => $requisition->acceptsExpenseReports() ? $requisition->expenseReportDueOn()->toDateString() : null,
                'is_expense_report_late' => $requisition->acceptsExpenseReports() && today()->greaterThan($requisition->expenseReportDueOn()),
                'cancellation' => $requisition->status === RequisitionStatus::Cancelled ? [
                    'cancelled_at' => $requisition->cancelled_at?->toIso8601String(),
                    'cancelled_by' => $requisition->cancelledBy?->name,
                    'reason' => $requisition->cancellation_reason,
                ] : null,
            ],
            'items' => $requisition->items()
                ->with(['expenseType:id,code,name,calculation_method', 'vehicle:id,model,plate_number'])
                ->orderBy('id')
                ->get()
                ->map(fn (RequisitionItem $item): array => [
                    'id' => $item->id,
                    'expense_type_id' => $item->expense_type_id,
                    'expense_type' => $item->expenseType?->name,
                    'calculation_method' => $item->expenseType?->calculation_method->value,
                    'vehicle_id' => $item->vehicle_id,
                    'vehicle' => $item->vehicle?->model,
                    'description' => $item->description,
                    'origin' => $item->origin,
                    'destination' => $item->destination,
                    'distance_km' => $item->distance_km,
                    'tank_capacity_liters' => $item->tank_capacity_liters,
                    'km_per_liter' => $item->km_per_liter,
                    'fuel_price_per_liter' => $item->fuel_price_per_liter,
                    'people_count' => $item->people_count,
                    'days' => $item->days,
                    'meals_per_day' => $item->meals_per_day,
                    'unit_price' => $item->unit_price,
                    'quantity' => $item->quantity,
                    'unit' => $item->unit,
                    'amount' => $item->amount,
                ]),
            'deposits' => $requisition->payments()
                ->where('type', PaymentType::Advance)
                ->orderBy('paid_on')
                ->orderBy('id')
                ->get()
                ->map(fn (Payment $payment): array => [
                    'id' => $payment->id,
                    'paid_on' => $payment->paid_on->toDateString(),
                    'amount' => $payment->amount,
                    'payment_method' => $payment->payment_method->value,
                    'payment_method_label' => $payment->payment_method->label(),
                    'reference' => $payment->reference,
                    'has_proof' => $payment->proof_path !== null,
                ]),
            'approvals' => Approval::query()
                ->where(fn (Builder $query) => $query
                    ->whereMorphedTo('approvable', $requisition)
                    ->orWhereHasMorph('approvable', Payment::class, fn (Builder $payments) => $payments->whereBelongsTo($requisition)))
                ->with('approver:id,name')
                ->orderBy('decided_at')
                ->orderBy('id')
                ->get()
                ->map(fn (Approval $approval): array => [
                    'id' => $approval->id,
                    'stage' => $approval->stage->label(),
                    'decision' => $approval->decision->value,
                    'decision_label' => $approval->decision->label(),
                    'approver' => $approval->approver?->name,
                    'comments' => $approval->comments,
                    'decided_at' => $approval->decided_at->toIso8601String(),
                ]),
            'expenseReports' => $requisition->expenseReports()
                ->orderBy('sequence')
                ->get()
                ->map(fn (ExpenseReport $expenseReport): array => [
                    'id' => $expenseReport->id,
                    'sequence' => $expenseReport->sequence,
                    'status' => $expenseReport->status->value,
                    'status_label' => $expenseReport->status->label(),
                    'submitted_at' => $expenseReport->submitted_at?->toIso8601String(),
                    'total' => $expenseReport->totalAmount(),
                ]),
            'settlement' => $settlement !== null ? [
                ...$settlement,
                'blocker' => $isClosed ? null : $settlementBlocker,
                'closed_at' => $requisition->closed_at?->toIso8601String(),
                'closed_by' => $requisition->closedBy?->name,
                'payments' => $requisition->payments()
                    ->where('type', '!=', PaymentType::Advance)
                    ->with('approvals.approver:id,name')
                    ->orderBy('id')
                    ->get()
                    ->map(function (Payment $payment) use ($isClosed): array {
                        $rejection = $payment->rejection();

                        return [
                            'id' => $payment->id,
                            'type_label' => $payment->type->label(),
                            'amount' => $payment->amount,
                            'paid_on' => $payment->paid_on->toDateString(),
                            'payment_method_label' => $payment->payment_method->label(),
                            'reference' => $payment->reference,
                            'has_proof' => $payment->proof_path !== null,
                            'is_under_review' => ! $isClosed && $payment->type === PaymentType::Refund && $rejection === null,
                            'rejection' => $rejection === null ? null : [
                                'reason' => $rejection->comments,
                                'rejected_by' => $rejection->approver?->name,
                            ],
                        ];
                    }),
            ] : null,
            'vehicleInspections' => $this->vehicleInspections($requisition),
            'inspectionOptions' => [
                'checkPoints' => VehicleCheckPoint::options(),
                'results' => InspectionResult::options(),
                'carriedResults' => InspectionResult::carriedOptions(),
                'fuelLevels' => FuelLevel::options(),
                'shots' => VehicleShot::options(),
                'maxDamagePhotos' => VehicleInspectionShot::MaxDamagePhotos,
                'inspectors' => $canAssignInspectors
                    ? User::query()->enabled()->whereNotNull('email_verified_at')->orderBy('name')->get(['id', 'name'])
                    : [],
            ],
            'equipmentLoans' => $listEquipment->loans($requisition),
            'equipmentOptions' => $canChooseEquipment ? $listEquipment->options($requisition) : null,
            'equipmentConditions' => EquipmentCondition::options(),
            'pendingStage' => $requisition->currentApprovalStage()?->label(),
            'can' => [
                'update' => $canUpdate,
                'delete' => Gate::allows('delete', $requisition),
                'decide' => $requisition->currentApprovalStage() !== null && Gate::allows('decide', $requisition),
                'cancel' => Gate::allows('cancel', $requisition),
                'registerDeposit' => $canRegisterDeposit,
                'closeSettlement' => $hasSettlement && $settlementBlocker === null && Gate::allows('closeSettlement', $requisition),
                'registerRefund' => $canRegisterRefund,
                'rejectRefund' => $hasSettlement && ! $isClosed && Gate::allows('closeSettlement', $requisition),
                'createExpenseReport' => $requisition->acceptsExpenseReports() && Gate::allows('createExpenseReport', $requisition),
                'assignInspectors' => $canAssignInspectors,
            ],
            'paymentMethods' => $canRegisterDeposit ? PaymentMethod::options() : null,
            'refundMethods' => $canRegisterRefund ? PaymentMethod::refundOptions() : null,
            'itemForm' => $canUpdate ? $this->itemFormOptions($requisition) : null,
            'editForm' => $canUpdate ? [
                'options' => $this->formOptions($requisition->requester()->firstOrFail(), $requisition),
                'values' => [
                    'id' => $requisition->id,
                    'number' => $requisition->number,
                    'sequence' => $requisition->sequence,
                    'business_unit_id' => $requisition->business_unit_id,
                    'project_id' => $requisition->project_id,
                    'department_id' => $requisition->department_id,
                    'bank_account_id' => $requisition->bank_account_id,
                    'vehicle_id' => $requisition->vehicle_id,
                    'is_deductible' => $requisition->is_deductible,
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

        DB::transaction(fn () => $requisition->lockForOpenMutation()->delete());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Se eliminó el borrador {$requisition->number}."]);

        return to_route('requisitions.index');
    }

    /**
     * One entry per vehicle the trip uses, with its inspection once someone is responsible for it, and what the signed-in
     * user can do with it (docs/reglas-de-negocio.md#revisión-del-vehículo). An inspection of a vehicle that was later
     * removed from the items is still listed, so nothing recorded is hidden.
     *
     * @return array<int, array<string, mixed>>
     */
    private function vehicleInspections(Requisition $requisition): array
    {
        $inspections = $requisition->vehicleInspections()
            ->with(['vehicle:id,model,plate_number', 'inspector:id,name', 'requisition', 'items', 'itemChecks', 'shots'])
            ->get()
            ->keyBy('vehicle_id');

        $checklistOrder = array_flip(array_column(VehicleCheckPoint::cases(), 'value'));
        $shotOrder = array_flip(array_column(VehicleShot::cases(), 'value'));
        $shotMomentOrder = array_flip(array_column(InspectionMoment::cases(), 'value'));

        $vehicles = $requisition->inspectableVehicles()
            ->concat($inspections->pluck('vehicle')->filter())
            ->unique('id')
            ->values();

        return $vehicles->map(function (Vehicle $vehicle) use ($inspections, $checklistOrder, $shotOrder, $shotMomentOrder): array {
            /** @var VehicleInspection|null $inspection */
            $inspection = $inspections->get($vehicle->id);

            return [
                'vehicle' => $vehicle->only(['id', 'model', 'plate_number']),
                'inspection' => $inspection === null ? null : [
                    'id' => $inspection->id,
                    'inspector_id' => $inspection->inspector_id,
                    'inspector' => $inspection->inspector?->name,
                    'inspected_at' => $inspection->inspected_at?->toIso8601String(),
                    'can_fill' => Gate::allows('update', $inspection),
                    'can_reassign' => $inspection->isPending() && Gate::allows('reassign', $inspection),
                    'can_record_arrival' => ! $inspection->isPending() && Gate::allows('recordArrival', $inspection),
                    'previous_km' => $inspection->previousKm(),
                    'departure_km' => $inspection->departure_km,
                    'departure_fuel_level' => $inspection->departure_fuel_level?->value,
                    'destination_arrival_km' => $inspection->destination_arrival_km,
                    'destination_departure_km' => $inspection->destination_departure_km,
                    'arrival_km' => $inspection->arrival_km,
                    'arrival_fuel_level' => $inspection->arrival_fuel_level?->value,
                    'arrival_damage' => $inspection->arrival_damage,
                    'outbound_km' => $inspection->outboundKm(),
                    'local_km' => $inspection->localKm(),
                    'return_km' => $inspection->returnKm(),
                    'distance_km' => $inspection->distanceKm(),
                    'notes' => $inspection->notes,
                    'attention_count' => $inspection->attentionCount(),
                    'items' => $inspection->items
                        ->sortBy(fn (VehicleInspectionItem $item): int => $checklistOrder[$item->check_point->value])
                        ->values()
                        ->map(fn (VehicleInspectionItem $item): array => [
                            'id' => $item->id,
                            'check_point' => $item->check_point->value,
                            'result' => $item->result->value,
                            'comment' => $item->comment,
                            'has_photo' => $item->photo_path !== null,
                        ])
                        ->all(),
                    'shots' => $inspection->shots
                        ->sortBy(fn (VehicleInspectionShot $shot): array => [$shotMomentOrder[$shot->moment->value], $shotOrder[$shot->shot->value], $shot->id])
                        ->values()
                        ->map(fn (VehicleInspectionShot $shot): array => [
                            'id' => $shot->id,
                            'moment' => $shot->moment->value,
                            'shot' => $shot->shot->value,
                        ])
                        ->all(),
                    'articles' => $inspection->itemsToCheck()
                        ->map(fn (VehicleItemCheck $check): array => [
                            'id' => $check->vehicle_item_id,
                            'name' => $check->name,
                            'known_status' => $check->knownStatus()->value,
                            'departure_status' => $check->departure_status?->value,
                            'departure_comment' => $check->departure_comment,
                            'arrival_status' => $check->arrival_status?->value,
                            'arrival_comment' => $check->arrival_comment,
                            'problem' => $check->problem(),
                            'problem_comment' => $check->problemComment(),
                        ])
                        ->all(),
                ],
            ];
        })->all();
    }

    /**
     * The choices of the filters, only the ones the requisitions of the scope use. The requester, the department and
     * the business unit are only for everyone's list, and the business unit only when there is more than one.
     *
     * @param  Closure(Builder<Requisition>): mixed  $inScope
     * @return array{projects: Collection<int, Project>, requesters: Collection<int, User>|list<never>, departments: Collection<int, Department>|list<never>, businessUnits: Collection<int, BusinessUnit>|list<never>}
     */
    private function filterOptions(RequisitionScope $scope, Closure $inScope): array
    {
        $isEveryones = $scope === RequisitionScope::All;
        $businessUnits = $isEveryones
            ? BusinessUnit::query()->whereHas('requisitions')->orderBy('code')->get(['id', 'code', 'name'])
            : collect();

        return [
            'projects' => Project::query()->whereHas('requisitions', $inScope)->orderBy('code')->get(['id', 'code', 'name']),
            'requesters' => $isEveryones ? User::query()->whereHas('requisitions')->orderBy('name')->get(['id', 'name']) : [],
            'departments' => $isEveryones ? Department::query()->whereHas('requisitions')->orderBy('name')->get(['id', 'name']) : [],
            'businessUnits' => $businessUnits->count() > 1 ? $businessUnits : [],
        ];
    }

    /**
     * Catalogs for the form, the vehicles with the trips that have them occupied, and the active bank accounts of the
     * requester for the deposit.
     *
     * @return array<string, mixed>
     */
    private function formOptions(User $requester, ?Requisition $requisition = null): array
    {
        return [
            'businessUnits' => BusinessUnit::query()->orderBy('code')->get(['id', 'code', 'name']),
            'projects' => Project::query()->orderBy('code')->get(['id', 'code', 'name']),
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
            'vehicles' => $this->vehicleOptions($requisition),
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

    /**
     * What the item dialog needs: the expense types that can be requested, with the rates in force on the
     * request date, the active vehicles and how many days the trip lasts.
     *
     * @return array<string, mixed>
     */
    private function itemFormOptions(Requisition $requisition): array
    {
        return [
            'expenseTypes' => ExpenseType::query()
                ->where('is_requestable', true)
                ->unless($requisition->is_deductible, fn (Builder $query) => $query->where('calculation_method', '!=', CalculationMethod::FuelByDistance))
                ->with(['expenseRates' => fn (HasMany $query) => $query->validOn($requisition->requested_on)->orderBy('name')])
                ->orderBy('sort_order')
                ->get()
                ->map(fn (ExpenseType $expenseType): array => [
                    'id' => $expenseType->id,
                    'code' => $expenseType->code,
                    'name' => $expenseType->name,
                    'calculation_method' => $expenseType->calculation_method->value,
                    'default_unit' => $expenseType->default_unit,
                    'rates' => $expenseType->expenseRates->map(fn (ExpenseRate $rate): array => [
                        'id' => $rate->id,
                        'name' => $rate->name,
                        'amount' => $rate->amount,
                    ]),
                ]),
            'vehicles' => $this->vehicleOptions($requisition),
            'vehicleId' => $requisition->vehicle_id,
            'trip' => ['starts_on' => $requisition->starts_on->toDateString(), 'ends_on' => $requisition->ends_on->toDateString()],
            'tripDays' => (int) $requisition->starts_on->diffInDays($requisition->ends_on) + 1,
        ];
    }

    /**
     * The active vehicles, with the services that are close or overdue and the other trips that have each one occupied.
     *
     * @return array<int, array<string, mixed>>
     */
    private function vehicleOptions(?Requisition $requisition): array
    {
        $bookings = $this->listBookings->ofVehicles($requisition);

        return Vehicle::query()
            ->where('is_active', true)
            ->orderBy('model')
            ->with(Vehicle::ServiceRelations)
            ->get(['id', 'model', 'plate_number', 'tank_capacity_liters', 'km_per_liter'])
            ->map(fn (Vehicle $vehicle): array => [
                ...$vehicle->only(['id', 'model', 'plate_number', 'tank_capacity_liters', 'km_per_liter']),
                'bookings' => $bookings[$vehicle->id] ?? [],
                'service_warnings' => $vehicle->serviceWarnings(),
            ])
            ->all();
    }
}
