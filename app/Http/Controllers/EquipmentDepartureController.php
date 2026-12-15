<?php

namespace App\Http\Controllers;

use App\Http\Requests\HandOutEquipmentRequest;
use App\Models\EquipmentLoan;
use App\Models\User;
use App\Services\Equipment\HandOutEquipment;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class EquipmentDepartureController extends Controller
{
    /**
     * Register that an equipment leaves for the trip that asked for it, unless it turns out that it cannot.
     */
    public function store(HandOutEquipmentRequest $request, EquipmentLoan $equipmentLoan, #[CurrentUser] User $user, HandOutEquipment $handOutEquipment): RedirectResponse
    {
        $left = $handOutEquipment->handle($equipmentLoan, $user, $request->condition(), $request->notes(), $request->items(), $request->takenItemIds());

        Inertia::flash('toast', $left
            ? ['type' => 'success', 'message' => 'Se registró la salida del equipo.']
            : ['type' => 'warning', 'message' => 'El equipo no salió: quedó como no disponible.']);

        return to_route('requisitions.show', $equipmentLoan->requisition_id);
    }
}
