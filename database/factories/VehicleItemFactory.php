<?php

namespace Database\Factories;

use App\Enums\EquipmentCondition;
use App\Models\Vehicle;
use App\Models\VehicleItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VehicleItem>
 */
class VehicleItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vehicle_id' => Vehicle::factory(),
            'name' => fake()->randomElement(['Extintor', 'Gato', 'Llave de cruz', 'Botiquín']),
            'quantity' => 1,
            'condition' => EquipmentCondition::Good,
        ];
    }
}
