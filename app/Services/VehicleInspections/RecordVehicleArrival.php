<?php

namespace App\Services\VehicleInspections;

use App\Models\Requisition;
use App\Models\User;
use App\Models\VehicleInspection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RecordVehicleArrival
{
    /**
     * Save the odometer reading when the vehicle comes back; the distance driven is calculated from it
     * (docs/reglas-de-negocio.md#revisión-del-vehículo). Recording it again corrects it.
     */
    public function handle(Requisition $requisition, VehicleInspection $inspection, User $user, int $arrivalKm): VehicleInspection
    {
        return DB::transaction(function () use ($requisition, $inspection, $user, $arrivalKm): VehicleInspection {
            $requisition = $requisition->lockForOpenMutation();

            if (! $requisition->acceptsVehicleInspections()) {
                throw ValidationException::withMessages(['requisition' => 'La revisión del vehículo ya no se puede cambiar en esta requisición.']);
            }

            $inspection = $requisition->vehicleInspections()->whereKey($inspection->getKey())->firstOrFail();
            Gate::forUser($user)->authorize('recordArrival', $inspection);

            if ($inspection->isPending()) {
                throw ValidationException::withMessages(['arrival_km' => 'Primero se llena la revisión con el kilometraje de salida.']);
            }

            $inspection->update([
                'arrival_km' => $arrivalKm,
                'arrived_at' => now(),
            ]);

            return $inspection;
        });
    }
}
