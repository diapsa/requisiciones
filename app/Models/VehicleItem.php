<?php

namespace App\Models;

use App\Enums\EquipmentCondition;
use Database\Factories\VehicleItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Something a vehicle carries: the spare tire, the jack, the fire extinguisher... (docs/reglas-de-negocio.md#inventario-del-vehículo).
 * One that is taken out of the vehicle is kept as soft-deleted, so its history stays.
 *
 * @property int $id
 * @property int $vehicle_id
 * @property string $name
 * @property int $quantity
 * @property string|null $serial_number
 * @property EquipmentCondition $condition
 * @property string|null $comments
 */
#[Fillable(['name', 'quantity', 'serial_number', 'condition', 'comments'])]
class VehicleItem extends Model
{
    /** @use HasFactory<VehicleItemFactory> */
    use HasFactory, SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'condition' => EquipmentCondition::class,
        ];
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
