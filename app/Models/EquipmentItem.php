<?php

namespace App\Models;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentPlace;
use Database\Factories\EquipmentItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One piece of what an equipment includes: a battery, a charger, a sensor... Each one has its own serial number and
 * place. One that is taken out of the equipment is kept as soft-deleted, so its history stays.
 *
 * @property int $id
 * @property int $equipment_id
 * @property string $name
 * @property string|null $serial_number Required when it is saved; null only for pieces registered before it was.
 * @property EquipmentPlace $place
 * @property EquipmentCondition $condition
 */
#[Fillable(['name', 'serial_number', 'brand', 'model', 'business_unit_id', 'place', 'condition', 'comments'])]
class EquipmentItem extends Model
{
    /** @use HasFactory<EquipmentItemFactory> */
    use HasFactory, SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'place' => EquipmentPlace::class,
            'condition' => EquipmentCondition::class,
        ];
    }

    /** @return BelongsTo<Equipment, $this> */
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    /**
     * The last trip it went on.
     *
     * @return HasOne<EquipmentLoanItem, $this>
     */
    public function lastLoanItem(): HasOne
    {
        return $this->hasOne(EquipmentLoanItem::class)->latestOfMany();
    }

    /**
     * When it was left in the condition it is in.
     *
     * @return HasOne<EquipmentEvent, $this>
     */
    public function lastConditionEvent(): HasOne
    {
        return $this->hasOne(EquipmentEvent::class)->ofMany(
            ['id' => 'max'],
            fn (Builder $query) => $query->whereNotNull('condition'),
        );
    }

    /** @return BelongsTo<BusinessUnit, $this> */
    public function businessUnit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class);
    }
}
