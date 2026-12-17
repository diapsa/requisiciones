<?php

namespace App\Models;

use App\Enums\InspectionMoment;
use App\Enums\VehicleShot;
use Database\Factories\VehicleInspectionShotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One photo of the vehicle taken when it leaves or when it comes back: one of the required shots or a damage photo
 * (docs/reglas-de-negocio.md#revisión-del-vehículo). The file is on the private disk.
 *
 * @property int $vehicle_inspection_id
 * @property InspectionMoment $moment
 * @property VehicleShot $shot
 * @property string $path
 */
#[Fillable(['vehicle_inspection_id', 'moment', 'shot', 'path'])]
class VehicleInspectionShot extends Model
{
    /** @use HasFactory<VehicleInspectionShotFactory> */
    use HasFactory;

    /**
     * Damage photos each moment accepts.
     */
    public const int MaxDamagePhotos = 6;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'moment' => InspectionMoment::class,
            'shot' => VehicleShot::class,
        ];
    }

    /** @return BelongsTo<VehicleInspection, $this> */
    public function vehicleInspection(): BelongsTo
    {
        return $this->belongsTo(VehicleInspection::class);
    }
}
