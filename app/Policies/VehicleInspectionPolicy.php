<?php

namespace App\Policies;

use App\Models\Requisition;
use App\Models\User;
use App\Models\VehicleInspection;

/**
 * Who checks the vehicle of a trip (docs/reglas-de-negocio.md#revisión-del-vehículo). Administrators get every
 * ability through Gate::before; SaveVehicleInspection still checks the requisition status for them.
 */
class VehicleInspectionPolicy
{
    /**
     * Whoever can see the requisition: the requester, coordinators and managers.
     */
    public function view(User $user, VehicleInspection $vehicleInspection): bool
    {
        return $vehicleInspection->requisition !== null && $user->can('view', $vehicleInspection->requisition);
    }

    /**
     * The requester, who is in principle the one driving, while the requisition is not closed, rejected or cancelled.
     */
    public function create(User $user, Requisition $requisition): bool
    {
        return $requisition->requester_id === $user->id
            && $requisition->acceptsVehicleInspections();
    }

    /**
     * Checking the vehicle again changes the same inspection, under the same rule as filling it in.
     */
    public function update(User $user, VehicleInspection $vehicleInspection): bool
    {
        return $vehicleInspection->requisition !== null && $this->create($user, $vehicleInspection->requisition);
    }
}
