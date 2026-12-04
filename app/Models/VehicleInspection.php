<?php

namespace App\Models;

use App\Enums\InspectionResult;
use Carbon\CarbonImmutable;
use Database\Factories\VehicleInspectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The check of one vehicle before the trip of a requisition (docs/reglas-de-negocio.md#revisión-del-vehículo).
 * It is created when the requester assigns who checks the vehicle, and stays pending until that person fills it in.
 *
 * @property int $requisition_id
 * @property int $vehicle_id
 * @property int $inspector_id
 * @property int $assigned_by
 * @property string|null $notes
 * @property CarbonImmutable|null $inspected_at
 */
#[Fillable(['requisition_id', 'vehicle_id', 'inspector_id', 'assigned_by', 'notes', 'inspected_at'])]
class VehicleInspection extends Model
{
    /** @use HasFactory<VehicleInspectionFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'inspected_at' => 'datetime',
        ];
    }

    /**
     * The responsible person has not filled in the checklist yet.
     */
    public function isPending(): bool
    {
        return $this->inspected_at === null;
    }

    /**
     * How many points need attention, from the loaded items when they are loaded.
     */
    public function attentionCount(): int
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();

        return $items->where('result', InspectionResult::NeedsAttention)->count();
    }

    /** @return BelongsTo<Requisition, $this> */
    public function requisition(): BelongsTo
    {
        return $this->belongsTo(Requisition::class);
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return BelongsTo<User, $this> */
    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }

    /** @return BelongsTo<User, $this> */
    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /** @return HasMany<VehicleInspectionItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(VehicleInspectionItem::class);
    }
}
