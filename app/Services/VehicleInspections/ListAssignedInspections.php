<?php

namespace App\Services\VehicleInspections;

use App\Models\Requisition;
use App\Models\User;
use App\Models\VehicleInspection;
use Illuminate\Database\Eloquent\Builder;

/**
 * The vehicle checks a user was made responsible for and has not filled in yet, the oldest first.
 */
class ListAssignedInspections
{
    /**
     * @return array<int, array{id: int, requisition_id: int, number: string|null, service_description: string|null, starts_on: string|null, vehicle: array<string, mixed>|null}>
     */
    public function handle(User $user): array
    {
        return VehicleInspection::query()
            ->where('inspector_id', $user->id)
            ->whereNull('inspected_at')
            ->whereHas('requisition', fn (Builder $requisitions) => $requisitions->whereIn('status', Requisition::StatusesAcceptingVehicleInspections))
            ->with(['requisition:id,number,service_description,starts_on', 'vehicle:id,model,plate_number'])
            ->oldest('id')
            ->get()
            ->map(fn (VehicleInspection $inspection): array => [
                'id' => $inspection->id,
                'requisition_id' => $inspection->requisition_id,
                'number' => $inspection->requisition?->number,
                'service_description' => $inspection->requisition?->service_description,
                'starts_on' => $inspection->requisition?->starts_on->toDateString(),
                'vehicle' => $inspection->vehicle?->only(['id', 'model', 'plate_number']),
            ])
            ->all();
    }
}
