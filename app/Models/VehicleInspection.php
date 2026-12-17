<?php

namespace App\Models;

use App\Enums\FuelLevel;
use App\Enums\InspectionResult;
use App\Enums\VehicleItemStatus;
use Carbon\CarbonImmutable;
use Database\Factories\VehicleInspectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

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
 * @property int|null $destination_arrival_km What the odometer read when it got to the destination
 * @property int|null $destination_departure_km What the odometer read when it left the destination to come back
 * @property int|null $arrival_km What the odometer read back where it left from
 * @property FuelLevel|null $arrival_fuel_level
 * @property string|null $arrival_damage What the vehicle came back with; null when it came back without damage
 * @property string|null $arrival_photo_path
 * @property string|null $notes
 * @property CarbonImmutable|null $inspected_at
 * @property CarbonImmutable|null $arrived_at
 */
#[Fillable(['requisition_id', 'vehicle_id', 'inspector_id', 'assigned_by', 'departure_km', 'departure_fuel_level', 'destination_arrival_km', 'destination_departure_km', 'arrival_km', 'arrival_fuel_level', 'arrival_damage', 'arrival_photo_path', 'notes', 'inspected_at', 'arrived_at'])]
class VehicleInspection extends Model
{
    /** @use HasFactory<VehicleInspectionFactory> */
    use HasFactory;

    /**
     * The odometer readings of a trip in the order they are taken, with the name the user knows each one by.
     */
    private const array OdometerReadings = [
        'departure_km' => 'de salida',
        'destination_arrival_km' => 'de llegada al destino',
        'destination_departure_km' => 'de salida del destino',
        'arrival_km' => 'de regreso',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'departure_km' => 'integer',
            'departure_fuel_level' => FuelLevel::class,
            'destination_arrival_km' => 'integer',
            'destination_departure_km' => 'integer',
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
     * Kilometers driven on the whole trip, once the return is recorded. Calculated, never stored, like each part of it.
     */
    public function distanceKm(): ?int
    {
        return $this->kmBetween($this->departure_km, $this->arrival_km);
    }

    /**
     * Kilometers driven to get to the destination.
     */
    public function outboundKm(): ?int
    {
        return $this->kmBetween($this->departure_km, $this->destination_arrival_km);
    }

    /**
     * Kilometers driven at the destination: to the plant, to eat, to the lodging.
     */
    public function localKm(): ?int
    {
        return $this->kmBetween($this->destination_arrival_km, $this->destination_departure_km);
    }

    /**
     * Kilometers driven to come back from the destination.
     */
    public function returnKm(): ?int
    {
        return $this->kmBetween($this->destination_departure_km, $this->arrival_km);
    }

    private function kmBetween(?int $from, ?int $to): ?int
    {
        return $from !== null && $to !== null ? $to - $from : null;
    }

    /**
     * Each reading is at least the previous one, skipping the ones nobody has recorded. The error goes to the reading
     * that was just changed.
     *
     * @throws ValidationException
     */
    public function ensureOdometerGoesUp(): void
    {
        $previous = null;

        foreach (self::OdometerReadings as $field => $name) {
            $km = $this->getAttribute($field);

            if ($km === null) {
                continue;
            }

            if ($previous !== null && $km < $previous['km']) {
                throw ValidationException::withMessages($this->isDirty($field)
                    ? [$field => "El kilometraje {$name} no puede ser menor que el {$previous['name']} (".number_format($previous['km']).' km).']
                    : [$previous['field'] => "El kilometraje {$previous['name']} no puede ser mayor que el {$name} (".number_format($km).' km).']);
            }

            $previous = ['field' => $field, 'name' => $name, 'km' => $km];
        }
    }

    /**
     * The last odometer reading anyone recorded of the vehicle on its previous trip.
     */
    public function previousKm(): ?int
    {
        $previous = self::query()
            ->whereKeyNot($this->id)
            ->where('vehicle_id', $this->vehicle_id)
            ->whereNotNull('departure_km')
            ->whereHas('requisition', fn (Builder $requisitions) => $requisitions->whereDate('starts_on', '<=', $this->requisition?->starts_on))
            ->orderByDesc(Requisition::query()->select('starts_on')->whereColumn('requisitions.id', 'vehicle_inspections.requisition_id'))
            ->latest('inspected_at')
            ->first();

        return $previous?->lastKm();
    }

    /**
     * The last odometer reading anyone recorded on this trip.
     */
    public function lastKm(): ?int
    {
        return $this->arrival_km ?? $this->destination_departure_km ?? $this->destination_arrival_km ?? $this->departure_km;
    }

    /**
     * How many points need attention and how many articles of the vehicle were broken or lost, from the loaded
     * relations when they are loaded.
     */
    public function attentionCount(): int
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();
        $checks = $this->relationLoaded('itemChecks') ? $this->itemChecks : $this->itemChecks()->get();

        return $items->where('result', InspectionResult::NeedsAttention)->count()
            + $checks->filter(fn (VehicleItemCheck $check): bool => $check->problem() !== null)->count();
    }

    /**
     * What has to be looked for in the vehicle before it leaves: what was already checked on this trip and, until it
     * is back, anything else it carries, which is not saved yet.
     *
     * @return Collection<int, VehicleItemCheck>
     */
    public function itemsToCheck(): Collection
    {
        $checks = $this->itemChecks()->orderBy('id')->get();

        if ($this->arrived_at !== null) {
            return $checks;
        }

        $newItems = VehicleItem::query()
            ->where('vehicle_id', $this->vehicle_id)
            ->whereKeyNot($checks->pluck('vehicle_item_id')->all())
            ->orderBy('name')
            ->orderBy('number')
            ->get();

        foreach ($newItems as $item) {
            $checks->push($this->itemChecks()->make(['vehicle_item_id' => $item->id, 'name' => $item->label()])->setRelation('vehicleItem', $item));
        }

        return $checks;
    }

    /**
     * What left with the vehicle and has to come back with it.
     *
     * @return Collection<int, VehicleItemCheck>
     */
    public function itemsToReturn(): Collection
    {
        return $this->itemChecks()->where('departure_status', '!=', VehicleItemStatus::Missing)->orderBy('id')->get();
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

    /**
     * How what the vehicle carries was found.
     *
     * @return HasMany<VehicleItemCheck, $this>
     */
    public function itemChecks(): HasMany
    {
        return $this->hasMany(VehicleItemCheck::class);
    }

    /**
     * The photos of the vehicle taken when it left and when it came back.
     *
     * @return HasMany<VehicleInspectionShot, $this>
     */
    public function shots(): HasMany
    {
        return $this->hasMany(VehicleInspectionShot::class);
    }
}
