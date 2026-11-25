<?php

namespace App\Actions\Requisitions;

use App\Models\Requisition;

class UpdateRequisition
{
    /**
     * Update the trip data of a draft. The folio keeps its consecutive but follows a new business unit or project.
     *
     * @param  array{department_id: int, business_unit_id: int, project_id: int, bank_account_id: int, service_description: string, starts_on: string, ends_on: string}  $attributes
     */
    public function handle(Requisition $requisition, array $attributes): Requisition
    {
        $requisition->fill($attributes);
        $requisition->number = $requisition->folio();
        $requisition->save();

        return $requisition;
    }
}
