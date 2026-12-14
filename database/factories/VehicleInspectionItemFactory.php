<?php

namespace Database\Factories;

use App\Enums\InspectionResult;
use App\Enums\VehicleCheckPoint;
use App\Models\VehicleInspection;
use App\Models\VehicleInspectionItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VehicleInspectionItem>
 */
class VehicleInspectionItemFactory extends Factory
{
    /**
     * A point found in good condition, without comment or photo.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vehicle_inspection_id' => VehicleInspection::factory(),
            'check_point' => VehicleCheckPoint::Brakes,
            'result' => InspectionResult::Ok,
        ];
    }
}
