<?php

namespace Database\Factories;

use App\Enums\FuelLevel;
use App\Enums\InspectionResult;
use App\Enums\VehicleCheckPoint;
use App\Models\Requisition;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleInspection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VehicleInspection>
 */
class VehicleInspectionFactory extends Factory
{
    /**
     * An inspection assigned by the requester to another user and still pending; use withAllPoints() for a filled-in one.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'requisition_id' => Requisition::factory(),
            'vehicle_id' => Vehicle::factory(),
            'inspector_id' => User::factory(),
            'assigned_by' => fn (array $attributes) => Requisition::query()->find($attributes['requisition_id'])->requester_id ?? User::factory(),
        ];
    }

    /**
     * Filled in by the responsible person, with every point of the checklist set to the given result.
     */
    public function withAllPoints(InspectionResult $result = InspectionResult::Ok): static
    {
        return $this->state([
            'inspected_at' => now(),
            'departure_km' => 45200,
            'departure_fuel_level' => FuelLevel::Full,
        ])->afterCreating(function (VehicleInspection $inspection) use ($result): void {
            foreach (VehicleCheckPoint::cases() as $point) {
                $inspection->items()->create([
                    'check_point' => $point,
                    'result' => $result,
                    'comment' => $result === InspectionResult::NeedsAttention ? fake()->sentence() : null,
                ]);
            }
        });
    }
}
