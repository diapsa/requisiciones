<?php

namespace App\Services\Requisitions;

use App\Enums\RequisitionStatus;
use App\Models\Requisition;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelRequisition
{
    /**
     * Cancel a sent trip, with who did it and why. Its vehicles are free from now on and the equipment that has not left
     * is taken off the trip; the one already handed out stays with it until it is received
     * (docs/reglas-de-negocio.md#cancelación).
     */
    public function handle(Requisition $requisition, User $user, string $reason): Requisition
    {
        return DB::transaction(function () use ($requisition, $user, $reason): Requisition {
            $requisition = $requisition->lockForOpenMutation();

            if (! $requisition->acceptsCancellation()) {
                throw ValidationException::withMessages(['reason' => 'Esta requisición ya no se puede cancelar.']);
            }

            $requisition->update([
                'status' => RequisitionStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_by' => $user->id,
                'cancellation_reason' => $reason,
            ]);

            $requisition->equipmentLoans()->whereNull('handed_out_at')->delete();

            return $requisition;
        });
    }
}
