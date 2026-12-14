<?php

namespace Database\Factories;

use App\Enums\MaintenanceType;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleMaintenance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VehicleMaintenance>
 */
class VehicleMaintenanceFactory extends Factory
{
    /**
     * A preventive service done last month.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vehicle_id' => Vehicle::factory(),
            'registered_by' => User::factory(),
            'type' => MaintenanceType::Preventive,
            'performed_on' => today()->subMonth(),
            'odometer_km' => 45000,
            'description' => 'Cambio de aceite y filtros',
            'workshop' => fake()->company(),
            'cost' => fake()->randomFloat(2, 800, 9000),
        ];
    }
}
