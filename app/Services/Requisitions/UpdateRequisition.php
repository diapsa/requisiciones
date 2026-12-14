<?php

namespace App\Services\Requisitions;

use App\Models\Requisition;
use Illuminate\Support\Facades\DB;

class UpdateRequisition
{
    /**
     * Update the trip data of a draft. The folio keeps its consecutive but follows a new business unit or project.
     * A draft that becomes NC no longer takes a vehicle, so whoever was going to check it is let go.
     *
     * @param  array{department_id: int, business_unit_id: int, project_id: int, bank_account_id: int, vehicle_id: int|null, is_deductible: bool, service_description: string, starts_on: string, ends_on: string}  $attributes
     */
    public function handle(Requisition $requisition, array $attributes): Requisition
    {
        return DB::transaction(function () use ($requisition, $attributes): Requisition {
            $requisition = $requisition->lockForOpenMutation();
            $requisition->fill($attributes);
            $requisition->number = $requisition->folio();
            $requisition->save();

            if (! $requisition->is_deductible) {
                $requisition->vehicleInspections()->whereNull('inspected_at')->delete();
            }

            return $requisition;
        });
    }
}
