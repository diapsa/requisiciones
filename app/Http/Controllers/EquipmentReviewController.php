<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewEquipmentRequest;
use App\Models\Equipment;
use App\Models\User;
use App\Services\Equipment\ReviewEquipment;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class EquipmentReviewController extends Controller
{
    /**
     * Register that an equipment and its articles were looked for, and how they were found.
     */
    public function store(ReviewEquipmentRequest $request, Equipment $equipment, #[CurrentUser] User $user, ReviewEquipment $reviewEquipment): RedirectResponse
    {
        $reviewEquipment->handle($equipment, $user, $request->condition(), $request->notes(), $request->items());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Se registró la revisión del equipo.']);

        return to_route('equipment.show', $equipment);
    }
}
