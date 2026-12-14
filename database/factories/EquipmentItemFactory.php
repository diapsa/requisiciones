<?php

namespace Database\Factories;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentPlace;
use App\Models\BusinessUnit;
use App\Models\Equipment;
use App\Models\EquipmentItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EquipmentItem>
 */
class EquipmentItemFactory extends Factory
{
    /**
     * An article in good condition.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'equipment_id' => Equipment::factory(),
            'name' => 'Base de cargador',
            'serial_number' => fake()->unique()->bothify('SN-#####'),
            'business_unit_id' => BusinessUnit::factory(),
            'place' => EquipmentPlace::CarryingCase,
            'condition' => EquipmentCondition::Good,
        ];
    }
}
