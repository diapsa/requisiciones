<?php

namespace App\Services\Requisitions;

use App\Enums\RequisitionStatus;
use App\Models\Requisition;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateRequisition
{
    /**
     * Create a draft with the next folio. The consecutive is shared by the whole system, never resets
     * and skips deleted drafts too, so a folio is never reused.
     *
     * @param  array{department_id: int, business_unit_id: int, project_id: int, bank_account_id: int, vehicle_id: int|null, is_deductible: bool, service_description: string, starts_on: string, ends_on: string}  $attributes
     */
    public function handle(User $requester, array $attributes): Requisition
    {
        return DB::transaction(function () use ($requester, $attributes): Requisition {
            $sequence = (int) Requisition::withTrashed()->lockForUpdate()->max('sequence') + 1;

            $requisition = new Requisition([
                ...$attributes,
                'sequence' => $sequence,
                'requested_on' => today(),
                'status' => RequisitionStatus::Draft,
                'approved_amount' => 0,
            ]);
            $requisition->requester()->associate($requester);
            $requisition->number = $requisition->folio();
            $requisition->save();

            return $requisition;
        });
    }
}
