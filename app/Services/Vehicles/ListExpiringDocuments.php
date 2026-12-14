<?php

namespace App\Services\Vehicles;

use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Date;

/**
 * The active vehicles whose insurance or verification expires within 15 days or already expired, for whoever looks
 * after the vehicles.
 */
class ListExpiringDocuments
{
    /**
     * @return list<array{id: int, model: string, plate_number: string|null, document_warnings: list<array{document: string, name: string, expires_on: string, remaining_days: int, status: string}>}>
     */
    public function handle(): array
    {
        $limit = Date::today()->addDays(Vehicle::DocumentWarningDays);

        return array_values(Vehicle::query()
            ->where('is_active', true)
            ->where(fn (Builder $query) => $query
                ->whereDate('insurance_expires_on', '<=', $limit)
                ->orWhereDate('verification_expires_on', '<=', $limit))
            ->orderBy('model')
            ->get(['id', 'model', 'plate_number', 'insurance_expires_on', 'verification_expires_on'])
            ->map(fn (Vehicle $vehicle): array => [
                'id' => $vehicle->id,
                'model' => $vehicle->model,
                'plate_number' => $vehicle->plate_number,
                'document_warnings' => $vehicle->documentWarnings(),
            ])
            ->all());
    }
}
