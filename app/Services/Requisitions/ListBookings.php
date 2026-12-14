<?php

namespace App\Services\Requisitions;

use App\Models\EquipmentLoan;
use App\Models\Requisition;
use Illuminate\Database\Eloquent\Builder;

/**
 * Which trips have each vehicle and equipment occupied (docs/reglas-de-negocio.md#vehículos-y-equipos-ocupados).
 * One that should already be back and is not is overdue: it only warns.
 *
 * @phpstan-type Booking array{number: string, requester: string|null, starts_on: string, ends_on: string, is_overdue: bool}
 */
class ListBookings
{
    /**
     * The bookings of each vehicle, by its id. A vehicle is free as soon as its return is recorded.
     *
     * @return array<int, list<Booking>>
     */
    public function ofVehicles(?Requisition $except = null): array
    {
        $requisitions = Requisition::query()
            ->whereIn('status', Requisition::OccupyingStatuses)
            ->when($except, fn (Builder $query, Requisition $except) => $query->whereKeyNot($except->id))
            ->with(['requester:id,name', 'items', 'vehicleInspections'])
            ->orderBy('starts_on')
            ->get();

        $bookings = [];

        foreach ($requisitions as $requisition) {
            $inspections = $requisition->vehicleInspections->keyBy('vehicle_id');
            $vehicleIds = $requisition->items->pluck('vehicle_id')->push($requisition->vehicle_id)->filter()->unique();

            foreach ($vehicleIds as $vehicleId) {
                $inspection = $inspections->get($vehicleId);
                $hasLeft = $inspection?->inspected_at !== null;

                if ($inspection?->arrival_km === null && ($hasLeft || ! $this->isOver($requisition))) {
                    $bookings[$vehicleId][] = $this->booking($requisition);
                }
            }
        }

        return $bookings;
    }

    /**
     * The bookings of each equipment, by its id. What is out stays with its trip, even a closed one, until it comes back.
     *
     * @return array<int, list<Booking>>
     */
    public function ofEquipment(?Requisition $except = null): array
    {
        $loans = EquipmentLoan::query()
            ->whereNull('returned_at')
            ->when($except, fn (Builder $query, Requisition $except) => $query->where('requisition_id', '!=', $except->id))
            ->whereHas('requisition')
            ->with('requisition.requester:id,name')
            ->get()
            ->sortBy('requisition.starts_on');

        $bookings = [];

        foreach ($loans as $loan) {
            $requisition = $loan->requisition;
            $isOut = $loan->handed_out_at !== null;

            if ($requisition !== null && ($isOut || (in_array($requisition->status, Requisition::OccupyingStatuses, true) && ! $this->isOver($requisition)))) {
                $bookings[$loan->equipment_id][] = $this->booking($requisition);
            }
        }

        return $bookings;
    }

    /**
     * The booking that leaves no room for the trip: one on any of its days, the first and the last included.
     *
     * @param  list<Booking>  $bookings
     * @return Booking|null
     */
    public function blocking(array $bookings, Requisition $requisition): ?array
    {
        return array_find($bookings, fn (array $booking): bool => ! $booking['is_overdue']
            && $booking['starts_on'] <= $requisition->ends_on->toDateString()
            && $booking['ends_on'] >= $requisition->starts_on->toDateString());
    }

    /**
     * @return Booking
     */
    private function booking(Requisition $requisition): array
    {
        return [
            'number' => $requisition->number,
            'requester' => $requisition->requester?->name,
            'starts_on' => $requisition->starts_on->toDateString(),
            'ends_on' => $requisition->ends_on->toDateString(),
            'is_overdue' => $this->isOver($requisition),
        ];
    }

    private function isOver(Requisition $requisition): bool
    {
        return $requisition->ends_on->isBefore(today());
    }
}
