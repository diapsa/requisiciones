<?php

namespace App\Services\Vehicles;

use App\Models\Vehicle;

/**
 * The active vehicles with services that are close or overdue, for whoever takes them to the workshop.
 */
class ListDueServices
{
    /**
     * @return list<array{id: int, model: string, plate_number: string|null, service_warnings: list<array{id: int, name: string, interval_km: int|null, interval_months: int|null, baseline_on: string, baseline_km: int, last_on: string, last_km: int, due_on: string|null, due_km: int|null, remaining_days: int|null, remaining_km: int|null, status: string}>}>
     */
    public function handle(): array
    {
        return array_values(Vehicle::query()
            ->where('is_active', true)
            ->whereHas('scheduledServices')
            ->with(Vehicle::ServiceRelations)
            ->orderBy('model')
            ->get()
            ->map(fn (Vehicle $vehicle): array => [
                'id' => $vehicle->id,
                'model' => $vehicle->model,
                'plate_number' => $vehicle->plate_number,
                'service_warnings' => $vehicle->serviceWarnings(),
            ])
            ->filter(fn (array $vehicle): bool => $vehicle['service_warnings'] !== [])
            ->all());
    }
}
