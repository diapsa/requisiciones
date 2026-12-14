<?php

namespace Database\Factories;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentPlace;
use App\Models\BusinessUnit;
use App\Models\Equipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
{
    /**
     * An equipment in good condition, ready to be taken.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'UP15000',
            'description' => 'Equipo de ultrasonido',
            'serial_number' => fake()->unique()->bothify('######?'),
            'brand' => 'UE Systems',
            'model' => 'UP 15000',
            'business_unit_id' => BusinessUnit::factory(),
            'place' => EquipmentPlace::Office,
            'condition' => EquipmentCondition::Good,
            'is_active' => true,
        ];
    }
}
