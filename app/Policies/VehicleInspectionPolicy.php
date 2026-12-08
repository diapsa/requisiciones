<?php

namespace App\Policies;

use App\Models\Requisition;
use App\Models\User;
use App\Models\VehicleInspection;

/**
 * Who assigns and who fills in the vehicle inspection of a trip (docs/reglas-de-negocio.md#revisión-del-vehículo).
 * Administrators get every ability through Gate::before; the services still check the requisition status for them.
 */
class VehicleInspectionPolicy
{
    /**
     * Whoever can see the requisition, which includes the person responsible for the inspection.
     */
    public function view(User $user, VehicleInspection $vehicleInspection): bool
    {
        return $vehicleInspection->requisition !== null && $user->can('view', $vehicleInspection->requisition);
    }

    /**
     * The requester assigns who checks each vehicle, while the requisition is not closed, rejected or cancelled.
     */
    public function create(User $user, Requisition $requisition): bool
    {
        return $requisition->requester_id === $user->id
            && $requisition->acceptsVehicleInspections();
    }

    /**
     * The requester changes the person responsible while the checklist is still pending.
     */
    public function reassign(User $user, VehicleInspection $vehicleInspection): bool
    {
        return $vehicleInspection->isPending()
            && $vehicleInspection->requisition !== null
            && $this->create($user, $vehicleInspection->requisition);
    }

    /**
     * The destination and the return are recorded once the checklist is done, by the person responsible or by the requester,
     * because either of them may be the one driving.
     */
    public function recordArrival(User $user, VehicleInspection $vehicleInspection): bool
    {
        return ! $vehicleInspection->isPending()
            && in_array($user->id, [$vehicleInspection->inspector_id, $vehicleInspection->requisition?->requester_id], true)
            && $vehicleInspection->requisition?->acceptsVehicleInspections() === true;
    }

    /**
     * Only the person responsible fills in the checklist and uploads the photos, and may check the vehicle again
     * until the requisition is finished.
     */
    public function update(User $user, VehicleInspection $vehicleInspection): bool
    {
        return $vehicleInspection->inspector_id === $user->id
            && $vehicleInspection->requisition?->acceptsVehicleInspections() === true;
    }
}
