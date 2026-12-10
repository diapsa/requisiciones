<?php

namespace App\Http\Controllers;

use App\Enums\EquipmentCondition;
use App\Enums\VehicleItemEventType;
use App\Http\Requests\ReplaceEquipmentItemRequest;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleItem;
use App\Services\Vehicles\TrackVehicleItem;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class VehicleItemReplacementController extends Controller
{
    /**
     * A new piece takes the place of an article that broke or got lost. The route binds it scoped to the vehicle.
     */
    public function store(ReplaceEquipmentItemRequest $request, Vehicle $vehicle, VehicleItem $item, #[CurrentUser] User $user, TrackVehicleItem $trackVehicleItem): RedirectResponse
    {
        $item->fill(['condition' => EquipmentCondition::Good, 'serial_number' => $request->validated('serial_number')]);
        $trackVehicleItem->save($item, $user, VehicleItemEventType::Replaced, $request->reason());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Artículo repuesto.']);

        return to_route('vehicles.items.index', $vehicle);
    }
}
