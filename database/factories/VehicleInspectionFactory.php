<?php

namespace Database\Factories;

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
     * An inspection without points; use withAllPoints() for a complete one.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'requisition_id' => Requisition::factory(),
            'vehicle_id' => Vehicle::factory(),
            'inspector_id' => fn (array $attributes) => Requisition::query()->find($attributes['requisition_id'])->requester_id ?? User::factory(),
            'inspected_at' => now(),
        ];
    }

    /**
     * Every point of the checklist with the given result.
     */
    public function withAllPoints(InspectionResult $result = InspectionResult::Ok): static
    {
        return $this->afterCreating(function (VehicleInspection $inspection) use ($result): void {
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
