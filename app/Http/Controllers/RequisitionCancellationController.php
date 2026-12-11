<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelRequisitionRequest;
use App\Models\Requisition;
use App\Models\User;
use App\Services\Requisitions\CancelRequisition;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class RequisitionCancellationController extends Controller
{
    /**
     * Cancel a sent requisition. When equipment of the trip is still out, it says so: it still has to be returned.
     */
    public function store(CancelRequisitionRequest $request, Requisition $requisition, #[CurrentUser] User $user, CancelRequisition $cancelRequisition): RedirectResponse
    {
        $cancelRequisition->handle($requisition, $user, $request->reason());

        $equipmentOut = $requisition->equipmentLoans()->out()->count();
        $message = "Se canceló {$requisition->number}.".match ($equipmentOut) {
            0 => '',
            1 => ' El equipo que ya se entregó sigue pendiente de devolver.',
            default => " Los {$equipmentOut} equipos que ya se entregaron siguen pendientes de devolver.",
        };

        Inertia::flash('toast', ['type' => $equipmentOut === 0 ? 'success' : 'warning', 'message' => $message]);

        return to_route('requisitions.show', $requisition);
    }
}
