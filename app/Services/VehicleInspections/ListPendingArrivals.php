<?php

namespace App\Services\VehicleInspections;

use App\Models\Requisition;
use App\Models\User;
use App\Models\VehicleInspection;
use Illuminate\Database\Eloquent\Builder;

/**
 * The vehicles that should already be back and whose arrival the user can record, as the person responsible or as the
 * requester, the oldest return first.
 */
class ListPendingArrivals
{
    /**
     * @return array<int, array{id: int, requisition_id: int, number: string|null, service_description: string|null, ends_on: string|null, vehicle: array<string, mixed>|null}>
     */
    public function handle(User $user): array
    {
        return VehicleInspection::query()
            ->whereNotNull('inspected_at')
            ->whereNull('arrival_km')
            ->where(fn (Builder $inspections) => $inspections
                ->where('inspector_id', $user->id)
                ->orWhereHas('requisition', fn (Builder $requisitions) => $requisitions->where('requester_id', $user->id)))
            ->whereHas('requisition', fn (Builder $requisitions) => $requisitions
                ->whereIn('status', Requisition::StatusesAcceptingVehicleInspections)
                ->whereDate('ends_on', '<=', today()))
            ->with(['requisition:id,number,service_description,ends_on', 'vehicle:id,model,plate_number'])
            ->get()
            ->sortBy('requisition.ends_on')
            ->values()
            ->map(fn (VehicleInspection $inspection): array => [
                'id' => $inspection->id,
                'requisition_id' => $inspection->requisition_id,
                'number' => $inspection->requisition?->number,
                'service_description' => $inspection->requisition?->service_description,
                'ends_on' => $inspection->requisition?->ends_on->toDateString(),
                'vehicle' => $inspection->vehicle?->only(['id', 'model', 'plate_number']),
            ])
            ->all();
    }
}
