<?php

namespace App\Models;

use App\Enums\VehicleItemStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * How an article of the vehicle was found when it left on a trip and when it came back.
 *
 * @property int $vehicle_inspection_id
 * @property int $vehicle_item_id
 * @property string $name What it was called and how many there were on that trip.
 * @property VehicleItemStatus|null $departure_status Null only while it is not saved.
 * @property string|null $departure_comment
 * @property VehicleItemStatus|null $arrival_status
 * @property string|null $arrival_comment
 */
#[Fillable(['vehicle_item_id', 'name', 'departure_status', 'departure_comment', 'arrival_status', 'arrival_comment'])]
class VehicleItemCheck extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'departure_status' => VehicleItemStatus::class,
            'arrival_status' => VehicleItemStatus::class,
        ];
    }

    /**
     * How it was before anyone looked at it on this trip; afterwards, how it was found when the vehicle left.
     */
    public function knownStatus(): VehicleItemStatus
    {
        return $this->departure_status ?? $this->vehicleItem->status ?? VehicleItemStatus::Good;
    }

    /**
     * It broke or got lost between leaving and coming back.
     */
    public function wentWrongOnTheTrip(): bool
    {
        return $this->departure_status !== null && $this->arrival_status?->needsExplanation($this->departure_status) === true;
    }

    /**
     * What is wrong with it, in words; null when nothing is.
     */
    public function problem(): ?string
    {
        return $this->wentWrongOnTheTrip()
            ? $this->describe($this->arrival_status).' al regresar'
            : $this->describe($this->departure_status);
    }

    public function problemComment(): ?string
    {
        return $this->wentWrongOnTheTrip() ? $this->arrival_comment : $this->departure_comment;
    }

    private function describe(?VehicleItemStatus $status): ?string
    {
        return match ($status) {
            VehicleItemStatus::Missing => 'falta',
            VehicleItemStatus::Poor => 'en mal estado',
            default => null,
        };
    }

    /** @return BelongsTo<VehicleItem, $this> */
    public function vehicleItem(): BelongsTo
    {
        return $this->belongsTo(VehicleItem::class)->withTrashed();
    }
}
