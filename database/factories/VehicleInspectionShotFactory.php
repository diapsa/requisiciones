<?php

namespace Database\Factories;

use App\Enums\InspectionMoment;
use App\Enums\VehicleShot;
use App\Models\VehicleInspection;
use App\Models\VehicleInspectionShot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VehicleInspectionShot>
 */
class VehicleInspectionShotFactory extends Factory
{
    /**
     * The front of the vehicle when it leaves, pointing to a file that is not on the disk.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vehicle_inspection_id' => VehicleInspection::factory(),
            'moment' => InspectionMoment::Departure,
            'shot' => VehicleShot::Front,
            'path' => 'vehicle-inspections/'.fake()->uuid().'.jpg',
        ];
    }
}
