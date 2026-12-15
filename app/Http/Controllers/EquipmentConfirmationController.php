<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfirmEquipmentRequest;
use App\Models\EquipmentLoan;
use App\Models\User;
use App\Services\Equipment\ConfirmEquipment;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class EquipmentConfirmationController extends Controller
{
    /**
     * Whoever took an equipment confirms what they were given.
     */
    public function store(ConfirmEquipmentRequest $request, EquipmentLoan $equipmentLoan, #[CurrentUser] User $user, ConfirmEquipment $confirmEquipment): RedirectResponse
    {
        $confirmEquipment->handle($equipmentLoan, $user, $request->received(), $request->notes());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Se guardó lo que recibiste.']);

        return to_route('requisitions.show', $equipmentLoan->requisition_id);
    }
}
