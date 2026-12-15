<?php

namespace App\Models;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStage;
use App\Enums\ExpenseReportStatus;
use App\Enums\PaymentType;
use App\Enums\RequisitionStatus;
use App\Enums\Role;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\RequisitionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

/**
 * @property RequisitionStatus $status
 * @property CarbonImmutable $requested_on
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 * @property int|null $vehicle_id The company vehicle the trip takes, whether or not it asks for fuel.
 * @property bool $is_deductible False for an NC requisition: its expenses have no invoice and its deposit comes from another account.
 * @property string|null $approved_amount
 * @property CarbonImmutable|null $submitted_at
 * @property CarbonImmutable|null $terms_accepted_at
 * @property CarbonImmutable|null $closed_at
 * @property int|null $closed_by
 * @property CarbonImmutable|null $cancelled_at
 * @property int|null $cancelled_by
 * @property string|null $cancellation_reason
 */
#[Fillable(['number', 'sequence', 'requester_id', 'bank_account_id', 'department_id', 'business_unit_id', 'project_id', 'vehicle_id', 'is_deductible', 'service_description', 'service_location', 'requested_on', 'starts_on', 'ends_on', 'status', 'approved_amount', 'submitted_at', 'terms_accepted_at', 'closed_at', 'closed_by', 'cancelled_at', 'cancelled_by', 'cancellation_reason'])]
class Requisition extends Model
{
    /**
     * Until the requisition is finished, the vehicle can be assigned and checked (see acceptsVehicleInspections()).
     *
     * @var list<RequisitionStatus>
     */
    public const array StatusesAcceptingVehicleInspections = [
        RequisitionStatus::Draft,
        RequisitionStatus::Submitted,
        RequisitionStatus::Approved,
        RequisitionStatus::AdvanceReceived,
    ];

    /**
     * From when it is sent until it is finished, the trip keeps its vehicles and equipment occupied on its dates
     * (docs/reglas-de-negocio.md#vehículos-y-equipos-ocupados).
     *
     * @var list<RequisitionStatus>
     */
    public const array OccupyingStatuses = [
        RequisitionStatus::Submitted,
        RequisitionStatus::Approved,
        RequisitionStatus::AdvanceReceived,
    ];

    /** @use HasFactory<RequisitionFactory> */
    use HasFactory, SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'requested_on' => 'date',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'status' => RequisitionStatus::class,
            'is_deductible' => 'boolean',
            'approved_amount' => 'decimal:2',
            'submitted_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'closed_at' => 'datetime',
            'closed_by' => 'integer',
            'cancelled_at' => 'datetime',
            'cancelled_by' => 'integer',
        ];
    }

    /**
     * Who has to decide next on a sent requisition: the coordinator first, then the manager.
     * Only the decisions since it was last sent count, because a returned requisition starts over.
     */
    public function currentApprovalStage(): ?ApprovalStage
    {
        if ($this->status !== RequisitionStatus::Submitted) {
            return null;
        }

        $approvedByCoordinator = $this->approvals()
            ->where('stage', ApprovalStage::Coordinator)
            ->where('decision', ApprovalDecision::Approved)
            ->when($this->submitted_at, fn (Builder $query, CarbonInterface $submittedAt) => $query->where('decided_at', '>=', $submittedAt))
            ->exists();

        return $approvedByCoordinator ? ApprovalStage::Manager : ApprovalStage::Coordinator;
    }

    /**
     * Requisitions whose folio, service, project or requester contains the text.
     *
     * @param  Builder<Requisition>  $query
     */
    public function scopeMatching(Builder $query, string $text): void
    {
        $pattern = "%{$text}%";

        $query->where(fn (Builder $matches) => $matches
            ->whereLike('number', $pattern)
            ->orWhereLike('service_description', $pattern)
            ->orWhereHas('project', fn (Builder $project) => $project->whereLike('name', $pattern))
            ->orWhereHas('requester', fn (Builder $requester) => $requester->whereLike('name', $pattern)));
    }

    /**
     * Sent requisitions waiting for the user's decision: the ones no coordinator has authorized yet for a coordinator,
     * the ones a coordinator already authorized for a manager, and all of them for an administrator.
     * A coordinator also gets their own, because they give its first authorization; nobody else is asked about their own.
     *
     * @param  Builder<Requisition>  $query
     */
    public function scopeAwaitingDecisionBy(Builder $query, User $user): void
    {
        $query->where('status', RequisitionStatus::Submitted);

        $notTheirOwn = fn (Builder $requisitions) => $requisitions->where('requester_id', '!=', $user->id);

        $approvedByCoordinator = fn (Builder $approvals) => $approvals
            ->where('stage', ApprovalStage::Coordinator)
            ->where('decision', ApprovalDecision::Approved)
            ->where(fn (Builder $sinceSent) => $sinceSent
                ->whereNull('requisitions.submitted_at')
                ->orWhereColumn('approvals.decided_at', '>=', 'requisitions.submitted_at'));

        if ($user->hasRole(Role::Admin)) {
            $notTheirOwn($query);

            return;
        }

        if ($user->can('approve requisitions')) {
            $notTheirOwn($query)->whereHas('approvals', $approvedByCoordinator);

            return;
        }

        $query->whereDoesntHave('approvals', $approvedByCoordinator)
            ->unless($user->hasRole(Role::Coordinator), $notTheirOwn);
    }

    /**
     * Requisitions that can be settled now: authorized, every expense report resolved and at least one approved.
     * It mirrors settlementBlocker() in SQL, so both must change together.
     *
     * @param  Builder<Requisition>  $query
     */
    public function scopeReadyForSettlement(Builder $query): void
    {
        $query->whereIn('status', [RequisitionStatus::Approved, RequisitionStatus::AdvanceReceived])
            ->whereDoesntHave('expenseReports', fn (Builder $reports) => $reports
                ->whereIn('status', [ExpenseReportStatus::Draft, ExpenseReportStatus::Submitted]))
            ->whereHas('expenseReports', fn (Builder $reports) => $reports
                ->where('status', ExpenseReportStatus::Approved));
    }

    /**
     * Keep the total equal to the sum of the item amounts, added with exact decimals.
     * Once authorized, the total stays fixed (docs/reglas-de-negocio.md#total-de-la-requisición).
     */
    public function refreshTotal(): void
    {
        $this->update([
            'approved_amount' => (string) $this->items()->get()->reduce(
                fn (BigDecimal $total, RequisitionItem $item): BigDecimal => $total->plus($item->amount),
                BigDecimal::zero(),
            ),
        ]);
    }

    /**
     * The manager deposits the advance once the requisition is authorized, and may do it in more than one deposit.
     */
    public function acceptsDeposits(): bool
    {
        return in_array($this->status, [RequisitionStatus::Approved, RequisitionStatus::AdvanceReceived], true);
    }

    /**
     * A sent trip can be cancelled until the deposit is registered; from then on the money has gone out, and it is
     * settled with the expense reports (docs/reglas-de-negocio.md#cancelación).
     */
    public function acceptsCancellation(): bool
    {
        return in_array($this->status, [RequisitionStatus::Submitted, RequisitionStatus::Approved], true)
            && ! $this->expenseReports()->exists();
    }

    /**
     * Expenses are reported once the requisition is authorized, with or without the deposit registered yet,
     * because the requester may have paid something out of pocket.
     */
    public function acceptsExpenseReports(): bool
    {
        return $this->acceptsDeposits();
    }

    /**
     * Last day to report the expenses: the end of the month the trip ends in
     * (docs/reglas-de-negocio.md#plazo-para-comprobar). It only warns; a late report is still accepted.
     */
    public function expenseReportDueOn(): CarbonImmutable
    {
        return $this->ends_on->endOfMonth()->startOfDay();
    }

    /**
     * The vehicle is checked any time before the requisition is closed; it never blocks the flow
     * (docs/reglas-de-negocio.md#revisión-del-vehículo).
     */
    public function acceptsVehicleInspections(): bool
    {
        return in_array($this->status, self::StatusesAcceptingVehicleInspections, true);
    }

    /**
     * The equipment is chosen like the vehicles are checked: any time before the requisition is finished
     * (docs/reglas-de-negocio.md#equipos). An NC requisition takes none: it goes in the deductible one of the trip.
     */
    public function acceptsEquipment(): bool
    {
        return $this->is_deductible && $this->acceptsVehicleInspections();
    }

    /**
     * The vehicles the trip uses, the one it takes and those of its fuel items, sorted by model.
     *
     * @return Collection<int, Vehicle>
     */
    public function inspectableVehicles(): Collection
    {
        return Vehicle::query()
            ->whereKey($this->vehicle_id)
            ->orWhereIn('id', $this->items()->whereNotNull('vehicle_id')->select('vehicle_id'))
            ->orderBy('model')
            ->orderBy('id')
            ->get();
    }

    public function settlementBlocker(): ?string
    {
        if ($this->status === RequisitionStatus::Closed) {
            return 'Esta requisición ya está cerrada.';
        }

        if (! $this->acceptsExpenseReports()) {
            return 'La requisición debe estar autorizada o con depósito recibido.';
        }

        $statuses = $this->expenseReports()->get(['status'])->pluck('status');

        if (
            $statuses->contains(ExpenseReportStatus::Draft)
            || $statuses->contains(ExpenseReportStatus::Submitted)
        ) {
            return 'Resuelve las comprobaciones en borrador o en revisión antes de cerrar.';
        }

        return $statuses->contains(ExpenseReportStatus::Approved)
            ? null
            : 'Hace falta al menos una comprobación aprobada.';
    }

    /** Must be called inside the transaction that writes the requisition or its related records. */
    public function lockForOpenMutation(): self
    {
        $requisition = self::query()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();

        if ($requisition->status === RequisitionStatus::Closed) {
            throw ValidationException::withMessages(['requisition' => 'Esta requisición ya está cerrada.']);
        }

        return $requisition;
    }

    /**
     * The report the requester is still filling in, if any. There is at most one at a time.
     */
    public function draftExpenseReport(): ?ExpenseReport
    {
        return $this->expenseReports()->where('status', ExpenseReportStatus::Draft)->first();
    }

    /**
     * What the requester has registered as received so far, added with exact decimals.
     */
    public function depositedAmount(): string
    {
        return (string) $this->payments()
            ->where('type', PaymentType::Advance)
            ->get()
            ->reduce(fn (BigDecimal $total, Payment $payment): BigDecimal => $total->plus($payment->amount), BigDecimal::zero())
            ->toScale(2);
    }

    /**
     * Folio as in the Excel files: consecutive_UNIT_PROJECT, for example 089_SALT_CLIENTE.
     * Reads the codes by id, so it follows a business unit or project that was just changed.
     */
    public function folio(): string
    {
        return implode('_', [
            str_pad((string) $this->sequence, 3, '0', STR_PAD_LEFT),
            BusinessUnit::query()->findOrFail($this->business_unit_id)->code,
            Project::query()->findOrFail($this->project_id)->code,
        ]);
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /** @return BelongsTo<User, $this> */
    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /** @return BelongsTo<User, $this> */
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /** @return BelongsTo<BankAccount, $this> */
    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /** @return BelongsTo<BusinessUnit, $this> */
    public function businessUnit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class);
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return HasMany<RequisitionItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(RequisitionItem::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<ExpenseReport, $this> */
    public function expenseReports(): HasMany
    {
        return $this->hasMany(ExpenseReport::class);
    }

    /** @return HasMany<VehicleInspection, $this> */
    public function vehicleInspections(): HasMany
    {
        return $this->hasMany(VehicleInspection::class);
    }

    /**
     * The work equipment the trip asks for.
     *
     * @return HasMany<EquipmentLoan, $this>
     */
    public function equipmentLoans(): HasMany
    {
        return $this->hasMany(EquipmentLoan::class);
    }

    /** @return MorphMany<Approval, $this> */
    public function approvals(): MorphMany
    {
        return $this->morphMany(Approval::class, 'approvable');
    }
}
