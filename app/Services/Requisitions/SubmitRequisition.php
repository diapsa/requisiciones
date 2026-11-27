<?php

namespace App\Services\Requisitions;

use App\Enums\RequisitionStatus;
use App\Models\Requisition;
use Illuminate\Support\Facades\DB;

class SubmitRequisition
{
    /**
     * Send a draft to authorization: from here it can no longer be edited and it waits for the requester's
     * coordinator. The requester accepted the policies right now, so that moment is recorded too.
     */
    public function handle(Requisition $requisition): Requisition
    {
        return DB::transaction(function () use ($requisition): Requisition {
            $requisition = $requisition->lockForOpenMutation();
            $requisition->refreshTotal();
            $requisition->update([
                'status' => RequisitionStatus::Submitted,
                'submitted_at' => now(),
                'terms_accepted_at' => now(),
            ]);

            return $requisition;
        });
    }
}
