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
 *
 * @property int $requisition_id
 * @property int $vehicle_id
 * @property int $inspector_id
 * @property string|null $notes
 * @property CarbonImmutable $inspected_at
 */
#[Fillable(['requisition_id', 'vehicle_id', 'inspector_id', 'notes', 'inspected_at'])]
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

    /** @return HasMany<VehicleInspectionItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(VehicleInspectionItem::class);
    }
}
