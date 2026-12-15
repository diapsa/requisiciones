<?php

namespace App\Services\Requisitions;

use App\Enums\RequisitionStatus;
use App\Models\Equipment;
use App\Models\Requisition;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-import-type Booking from ListBookings
 */
class SubmitRequisition
{
    public function __construct(private ListBookings $listBookings) {}

    /**
     * Send a draft to authorization: from here it can no longer be edited and it waits for the requester's
     * coordinator. The requester accepted the policies right now, so that moment is recorded too. Its vehicles and
     * equipment become occupied, so none of them can be taken by a trip that was sent before.
     */
    public function handle(Requisition $requisition): Requisition
    {
        $vehicleIds = $requisition->inspectableVehicles()->modelKeys();
        $equipmentIds = $requisition->equipmentLoans()->pluck('equipment_id')->all();

        return DB::transaction(function () use ($requisition, $vehicleIds, $equipmentIds): Requisition {
            $requisition = $requisition->lockForOpenMutation();

            // Locked before reading the bookings, so two trips sent at the same time cannot both get them.
            Vehicle::query()->whereKey($vehicleIds)->orderBy('id')->lockForUpdate()->get();
            Equipment::query()->whereKey($equipmentIds)->orderBy('id')->lockForUpdate()->get();
            $this->ensureNothingIsOccupied($requisition);

            $requisition->refreshTotal();
            $requisition->update([
                'status' => RequisitionStatus::Submitted,
                'submitted_at' => now(),
                'terms_accepted_at' => now(),
            ]);

            return $requisition;
        });
    }

    private function ensureNothingIsOccupied(Requisition $requisition): void
    {
        $vehicleBookings = $this->listBookings->ofVehicles($requisition);
        $equipmentBookings = $this->listBookings->ofEquipment($requisition);
        $messages = [];

        foreach ($requisition->inspectableVehicles() as $vehicle) {
            $messages[] = $this->occupiedMessage($requisition, "{$vehicle->model} {$vehicle->plate_number}", $vehicleBookings[$vehicle->id] ?? []);
        }

        foreach ($requisition->equipmentLoans()->with('equipment')->get() as $loan) {
            $messages[] = $this->occupiedMessage($requisition, (string) $loan->equipment?->name, $equipmentBookings[$loan->equipment_id] ?? []);
        }

        $messages = array_filter($messages);

        if ($messages !== []) {
            throw ValidationException::withMessages(['requisition' => implode("\n", [...$messages, 'Elige otro o cambia las fechas del viaje.'])]);
        }
    }

    /**
     * Who has a vehicle or equipment on the days of the trip; null when it is free.
     *
     * @param  list<Booking>  $bookings
     */
    private function occupiedMessage(Requisition $requisition, string $name, array $bookings): ?string
    {
        $booking = $this->listBookings->blocking($bookings, $requisition);

        if ($booking === null) {
            return null;
        }

        $dates = Carbon::parse($booking['starts_on'])->format('d/m/Y').' al '.Carbon::parse($booking['ends_on'])->format('d/m/Y');

        return trim($name).": ya está ocupado del {$dates} por {$booking['requester']}.";
    }
}
