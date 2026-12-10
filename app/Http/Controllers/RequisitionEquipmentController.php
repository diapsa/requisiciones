<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChooseEquipmentRequest;
use App\Models\Requisition;
use App\Services\Equipment\ChooseEquipment;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class RequisitionEquipmentController extends Controller
{
    /**
     * The requester chooses the equipment the trip takes.
     */
    public function update(ChooseEquipmentRequest $request, Requisition $requisition, ChooseEquipment $chooseEquipment): RedirectResponse
    {
        $chooseEquipment->handle($requisition, $request->equipmentIds());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Se guardaron los equipos del viaje.']);

        return to_route('requisitions.show', $requisition);
    }
}
