<?php

namespace App\Models;

use App\Enums\FuelLevel;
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
 * @property int|null $departure_km
 * @property FuelLevel|null $departure_fuel_level
 * @property int|null $arrival_km
 * @property FuelLevel|null $arrival_fuel_level
 * @property string|null $arrival_damage What the vehicle came back with; null when it came back without damage
 * @property string|null $arrival_photo_path
 * @property string|null $notes
 * @property CarbonImmutable|null $inspected_at
 * @property CarbonImmutable|null $arrived_at
 */
#[Fillable(['requisition_id', 'vehicle_id', 'inspector_id', 'assigned_by', 'departure_km', 'departure_fuel_level', 'arrival_km', 'arrival_fuel_level', 'arrival_damage', 'arrival_photo_path', 'notes', 'inspected_at', 'arrived_at'])]
class VehicleInspection extends Model
{
    /** @use HasFactory<VehicleInspectionFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'departure_km' => 'integer',
            'departure_fuel_level' => FuelLevel::class,
            'arrival_km' => 'integer',
            'arrival_fuel_level' => FuelLevel::class,
            'inspected_at' => 'datetime',
            'arrived_at' => 'datetime',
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
     * Kilometers driven on the trip, once the arrival is recorded. Calculated, never stored.
     */
    public function distanceKm(): ?int
    {
        return $this->departure_km !== null && $this->arrival_km !== null
            ? $this->arrival_km - $this->departure_km
            : null;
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
