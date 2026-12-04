<?php

namespace App\Models;

use App\Enums\InspectionResult;
use App\Enums\VehicleCheckPoint;
use Database\Factories\VehicleInspectionItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One of the 17 points of a vehicle inspection.
 *
 * @property int $vehicle_inspection_id
 * @property VehicleCheckPoint $check_point
 * @property InspectionResult $result
 * @property string|null $comment
 * @property string|null $photo_path
 */
#[Fillable(['vehicle_inspection_id', 'check_point', 'result', 'comment', 'photo_path'])]
class VehicleInspectionItem extends Model
{
    /** @use HasFactory<VehicleInspectionItemFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'check_point' => VehicleCheckPoint::class,
            'result' => InspectionResult::class,
        ];
    }

    /** @return BelongsTo<VehicleInspection, $this> */
    public function vehicleInspection(): BelongsTo
    {
        return $this->belongsTo(VehicleInspection::class);
    }
}
