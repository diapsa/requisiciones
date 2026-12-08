<?php

namespace App\Services\VehicleInspections;

use App\Models\Requisition;
use App\Models\User;
use App\Models\VehicleInspection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RecordVehicleDestination
{
    /**
     * Save the odometer at the destination, from which the kilometers driven there are calculated
     * (docs/reglas-de-negocio.md#revisión-del-vehículo). Recording it again corrects it, also after the return.
     *
     * @param  array{destination_arrival_km: int|null, destination_departure_km: int|null}  $readings
     */
    public function handle(Requisition $requisition, VehicleInspection $inspection, User $user, array $readings): VehicleInspection
    {
        return DB::transaction(function () use ($requisition, $inspection, $user, $readings): VehicleInspection {
            $requisition = $requisition->lockForOpenMutation();

            if (! $requisition->acceptsVehicleInspections()) {
                throw ValidationException::withMessages(['requisition' => 'La revisión del vehículo ya no se puede cambiar en esta requisición.']);
            }

            $inspection = $requisition->vehicleInspections()->whereKey($inspection->getKey())->firstOrFail();
            Gate::forUser($user)->authorize('recordArrival', $inspection);

            if ($inspection->isPending()) {
                throw ValidationException::withMessages(['destination_arrival_km' => 'Primero se llena la revisión con el kilometraje de salida.']);
            }

            $inspection->fill($readings)->ensureOdometerGoesUp();
            $inspection->save();

            return $inspection;
        });
    }
}
