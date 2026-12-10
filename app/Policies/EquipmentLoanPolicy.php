<?php

namespace App\Policies;

use App\Models\EquipmentLoan;
use App\Models\User;

/**
 * Who hands out, confirms and receives the equipment of a trip (docs/reglas-de-negocio.md#equipos).
 */
class EquipmentLoanPolicy
{
    /**
     * Whoever looks after the equipment, but not for their own trip: nobody receives from themselves, not even an
     * administrator (see Gate::before in AppServiceProvider).
     */
    public function move(User $user, EquipmentLoan $equipmentLoan): bool
    {
        return $user->can('manage equipment')
            && $equipmentLoan->requisition !== null
            && $equipmentLoan->requisition->requester_id !== $user->id;
    }

    /**
     * Only whoever took it says what they were given.
     */
    public function confirm(User $user, EquipmentLoan $equipmentLoan): bool
    {
        return $equipmentLoan->requisition?->requester_id === $user->id;
    }
}
