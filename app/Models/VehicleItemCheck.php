<?php

namespace App\Models;

use App\Enums\EquipmentCondition;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * How an article of the vehicle was found when it left on a trip and when it came back.
 *
 * @property int $vehicle_inspection_id
 * @property int $vehicle_item_id
 * @property string $name What it was called and how many there were on that trip.
 * @property int $quantity
 * @property EquipmentCondition|null $departure_condition Null only while it is not saved.
 * @property string|null $departure_comment
 * @property EquipmentCondition|null $arrival_condition
 * @property string|null $arrival_comment
 */
#[Fillable(['vehicle_item_id', 'name', 'quantity', 'departure_condition', 'departure_comment', 'arrival_condition', 'arrival_comment'])]
class VehicleItemCheck extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'departure_condition' => EquipmentCondition::class,
            'arrival_condition' => EquipmentCondition::class,
        ];
    }

    /**
     * How it was before anyone looked at it on this trip; afterwards, how it was found when the vehicle left.
     */
    public function knownCondition(): EquipmentCondition
    {
        return $this->departure_condition ?? $this->vehicleItem()->firstOrFail()->condition;
    }

    /**
     * It was broken or lost at some point of the trip.
     */
    public function hasProblem(): bool
    {
        return $this->departure_condition?->isUsable() === false || $this->arrival_condition?->isUsable() === false;
    }

    /**
     * It was fine when the vehicle left and came back broken or did not come back.
     */
    public function wentWrongOnTheTrip(): bool
    {
        return $this->departure_condition?->isUsable() === true && $this->arrival_condition?->isUsable() === false;
    }

    /** @return BelongsTo<VehicleItem, $this> */
    public function vehicleItem(): BelongsTo
    {
        return $this->belongsTo(VehicleItem::class)->withTrashed();
    }
}
