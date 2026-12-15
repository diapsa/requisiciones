<?php

namespace Database\Factories;

use App\Enums\EquipmentCondition;
use App\Models\Equipment;
use App\Models\EquipmentLoan;
use App\Models\Requisition;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EquipmentLoan>
 */
class EquipmentLoanFactory extends Factory
{
    /**
     * An equipment a requisition asks for, still to be handed out.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'requisition_id' => Requisition::factory(),
            'equipment_id' => Equipment::factory(),
        ];
    }

    /**
     * Already handed out.
     */
    public function out(): static
    {
        return $this->state(fn (): array => [
            'handed_out_by' => User::factory(),
            'handed_out_at' => now(),
            'departure_condition' => EquipmentCondition::Good,
        ]);
    }
}
