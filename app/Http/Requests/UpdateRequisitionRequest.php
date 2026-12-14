<?php

namespace App\Http\Requests;

use App\Models\Requisition;
use Illuminate\Validation\Validator;

class UpdateRequisitionRequest extends StoreRequisitionRequest
{
    /**
     * Only the requester edits a draft (see RequisitionPolicy::update). Checked before validating.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->requisition()) ?? false;
    }

    /**
     * An NC requisition takes neither fuel, nor equipment, nor a vehicle check, so a draft that already has them has to
     * drop them first. Only whoever manages the equipment can take it off, and a check already filled in stays with
     * the trip (docs/reglas-de-negocio.md#requisiciones-nc).
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('is_deductible') || $this->boolean('is_deductible')) {
                    return;
                }

                $requisition = $this->requisition();

                if ($requisition->items()->whereNotNull('vehicle_id')->exists()) {
                    $validator->errors()->add('is_deductible', 'Quita las partidas de gasolina antes de marcarla como NC.');
                } elseif ($requisition->equipmentLoans()->exists()) {
                    $validator->errors()->add('is_deductible', 'Pide a quien administra los equipos que los quite antes de marcarla como NC.');
                } elseif ($requisition->vehicleInspections()->whereNotNull('inspected_at')->exists()) {
                    $validator->errors()->add('is_deductible', 'El vehículo ya se revisó para este viaje; haz la NC en una requisición aparte.');
                }
            },
        ];
    }

    /**
     * The deposit goes to the requester's account, even when an administrator edits the draft.
     */
    protected function requesterId(): ?int
    {
        return $this->requisition()->requester_id;
    }

    /**
     * The requisition bound to the {requisition} route parameter.
     */
    private function requisition(): Requisition
    {
        /** @var Requisition */
        return $this->route('requisition');
    }
}
