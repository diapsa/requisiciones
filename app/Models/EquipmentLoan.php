<?php

namespace App\Models;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentLoanStatus;
use App\Enums\RequisitionStatus;
use Carbon\CarbonImmutable;
use Database\Factories\EquipmentLoanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An equipment a requisition asks for, from the request until it comes back (docs/reglas-de-negocio.md#equipos).
 *
 * @property int $id
 * @property int $requisition_id
 * @property int $equipment_id
 * @property int|null $handed_out_by
 * @property CarbonImmutable|null $handed_out_at
 * @property EquipmentCondition|null $departure_condition
 * @property CarbonImmutable|null $confirmed_at When whoever took it confirmed what they were given.
 * @property string|null $confirmation_notes
 * @property int|null $received_by
 * @property CarbonImmutable|null $returned_at
 * @property EquipmentCondition|null $return_condition
 * @property string|null $return_notes
 */
#[Fillable(['requisition_id', 'equipment_id', 'handed_out_by', 'handed_out_at', 'departure_condition', 'confirmed_at', 'confirmation_notes', 'received_by', 'returned_at', 'return_condition', 'return_notes'])]
class EquipmentLoan extends Model
{
    /** @use HasFactory<EquipmentLoanFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'handed_out_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'returned_at' => 'datetime',
            'departure_condition' => EquipmentCondition::class,
            'return_condition' => EquipmentCondition::class,
        ];
    }

    public function status(): EquipmentLoanStatus
    {
        return match (true) {
            $this->returned_at !== null => EquipmentLoanStatus::Returned,
            $this->handed_out_at !== null => EquipmentLoanStatus::Out,
            default => EquipmentLoanStatus::Requested,
        };
    }

    /**
     * The equipment that left and has not come back.
     *
     * @param  Builder<EquipmentLoan>  $query
     */
    public function scopeOut(Builder $query): void
    {
        $query->whereNotNull('handed_out_at')->whereNull('returned_at');
    }

    /**
     * The equipment the user took and has not confirmed.
     *
     * @param  Builder<EquipmentLoan>  $query
     */
    public function scopeAwaitingConfirmationBy(Builder $query, User $user): void
    {
        $query->out()
            ->whereNull('confirmed_at')
            ->whereHas('requisition', fn (Builder $requisitions) => $requisitions->where('requester_id', $user->id));
    }

    /**
     * The equipment that has not left yet, for a requisition in one of the given statuses.
     *
     * @param  Builder<EquipmentLoan>  $query
     * @param  list<RequisitionStatus>  $statuses
     */
    public function scopeRequested(Builder $query, array $statuses): void
    {
        $query->whereNull('handed_out_at')
            ->whereHas('requisition', fn (Builder $requisitions) => $requisitions->whereIn('status', $statuses));
    }

    /** @return BelongsTo<Requisition, $this> */
    public function requisition(): BelongsTo
    {
        return $this->belongsTo(Requisition::class);
    }

    /** @return BelongsTo<Equipment, $this> */
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function handedOutBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handed_out_by');
    }

    /** @return BelongsTo<User, $this> */
    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /**
     * The articles that left with it.
     *
     * @return HasMany<EquipmentLoanItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(EquipmentLoanItem::class);
    }
}
