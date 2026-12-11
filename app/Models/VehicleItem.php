<?php

namespace App\Models;

use App\Enums\VehicleItemStatus;
use Database\Factories\VehicleItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One piece of what a vehicle carries: the spare tire, the jack, the fire extinguisher... (docs/reglas-de-negocio.md#inventario-del-vehículo).
 * One that is taken out of the vehicle is kept as soft-deleted, so its history stays.
 *
 * @property int $id
 * @property int $vehicle_id
 * @property string $name What the article is called; its pieces share it.
 * @property int|null $number Which piece it is; null when it is the only one.
 * @property string|null $serial_number
 * @property VehicleItemStatus $status
 * @property string|null $comments
 */
#[Fillable(['name', 'number', 'serial_number', 'status', 'comments'])]
class VehicleItem extends Model
{
    /** @use HasFactory<VehicleItemFactory> */
    use HasFactory, SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'status' => VehicleItemStatus::class,
        ];
    }

    /**
     * All the pieces of the article, this one included.
     *
     * @return Builder<VehicleItem>
     */
    public function pieces(): Builder
    {
        return self::query()->where('vehicle_id', $this->vehicle_id)->where('name', $this->name);
    }

    /**
     * "Llanta 2", or just "Gato" when there is only one.
     */
    public function label(): string
    {
        return trim("{$this->name} {$this->number}");
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
