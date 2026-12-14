<?php

namespace App\Http\Controllers;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentEventType;
use App\Http\Requests\ReplaceEquipmentItemRequest;
use App\Models\Equipment;
use App\Models\EquipmentItem;
use App\Models\User;
use App\Services\Equipment\TrackEquipment;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class EquipmentReplacementController extends Controller
{
    /**
     * A new piece takes the place of an article that broke or got lost. The route binds it scoped to the equipment.
     */
    public function store(ReplaceEquipmentItemRequest $request, Equipment $equipment, EquipmentItem $item, #[CurrentUser] User $user, TrackEquipment $trackEquipment): RedirectResponse
    {
        $item->fill(['condition' => EquipmentCondition::Good, 'serial_number' => $request->validated('serial_number')]);
        $trackEquipment->save($item, $user, EquipmentEventType::Replaced, $request->reason());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Artículo repuesto.']);

        return back();
    }
}
