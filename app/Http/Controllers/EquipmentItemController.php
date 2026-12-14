<?php

namespace App\Http\Controllers;

use App\Enums\EquipmentEventType;
use App\Http\Requests\RetireEquipmentItemRequest;
use App\Http\Requests\SaveEquipmentItemRequest;
use App\Models\Equipment;
use App\Models\EquipmentItem;
use App\Models\User;
use App\Services\Equipment\TrackEquipment;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class EquipmentItemController extends Controller
{
    /**
     * Add an article to an equipment.
     */
    public function store(SaveEquipmentItemRequest $request, Equipment $equipment, #[CurrentUser] User $user, TrackEquipment $trackEquipment): RedirectResponse
    {
        $trackEquipment->save($equipment->items()->make($request->item()), $user, EquipmentEventType::Added);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Artículo agregado.']);

        return to_route('equipment.show', $equipment);
    }

    /**
     * Edit an article. The route binds it scoped to the equipment.
     */
    public function update(SaveEquipmentItemRequest $request, Equipment $equipment, EquipmentItem $item, #[CurrentUser] User $user, TrackEquipment $trackEquipment): RedirectResponse
    {
        $trackEquipment->save($item->fill($request->item()), $user, EquipmentEventType::Edited, $request->reason());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Artículo actualizado.']);

        return to_route('equipment.show', $equipment);
    }

    /**
     * Take an article out of its equipment. It is not erased, and its history says who did it and why.
     */
    public function destroy(RetireEquipmentItemRequest $request, Equipment $equipment, EquipmentItem $item, #[CurrentUser] User $user, TrackEquipment $trackEquipment): RedirectResponse
    {
        DB::transaction(function () use ($request, $item, $user, $trackEquipment): void {
            $trackEquipment->record($item, $user, EquipmentEventType::Retired, $request->reason());
            $item->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Artículo dado de baja.']);

        return back();
    }
}
