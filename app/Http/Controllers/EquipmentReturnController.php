<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReceiveEquipmentRequest;
use App\Models\EquipmentLoan;
use App\Models\User;
use App\Services\Equipment\ReceiveEquipment;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class EquipmentReturnController extends Controller
{
    /**
     * Register that an equipment came back and how.
     */
    public function store(ReceiveEquipmentRequest $request, EquipmentLoan $equipmentLoan, #[CurrentUser] User $user, ReceiveEquipment $receiveEquipment): RedirectResponse
    {
        $receiveEquipment->handle($equipmentLoan, $user, $request->condition(), $request->notes(), $request->items());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Se registró la devolución del equipo.']);

        return to_route('requisitions.show', $equipmentLoan->requisition_id);
    }
}
