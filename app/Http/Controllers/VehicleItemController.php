<?php

namespace App\Http\Controllers;

use App\Enums\EquipmentCondition;
use App\Enums\VehicleItemEventType;
use App\Http\Requests\RetireEquipmentItemRequest;
use App\Http\Requests\SaveVehicleItemRequest;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleItem;
use App\Models\VehicleItemEvent;
use App\Services\Vehicles\TrackVehicleItem;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class VehicleItemController extends Controller
{
    /**
     * What a vehicle carries and everything that has happened to it, the most recent first.
     */
    public function index(Vehicle $vehicle): Response
    {
        return Inertia::render('vehicles/inventory', [
            'vehicle' => $vehicle->only(['id', 'model', 'plate_number']),
            'items' => $vehicle->items()
                ->orderBy('id')
                ->get()
                ->map(fn (VehicleItem $item): array => [
                    ...$item->only(['id', 'name', 'quantity', 'serial_number', 'comments']),
                    'condition' => $item->condition->value,
                    'condition_label' => $item->condition->label(),
                ]),
            'events' => $vehicle->itemEvents()
                ->with(['user:id,name', 'vehicleInspection.requisition.requester:id,name'])
                ->latest('id')
                ->get()
                ->map(function (VehicleItemEvent $event): array {
                    $trip = $event->vehicleInspection?->requisition;

                    return [
                        ...$event->only(['id', 'item_name', 'changes', 'reason']),
                        'item_id' => $event->vehicle_item_id,
                        'type_label' => $event->type->label(),
                        'user' => $event->user?->name,
                        'created_at' => $event->created_at->toIso8601String(),
                        'trip' => $trip === null ? null : [
                            'requisition_id' => $trip->id,
                            'number' => $trip->number ?? 'Sin folio',
                            'requester' => $trip->requester?->name,
                        ],
                    ];
                }),
            'conditions' => EquipmentCondition::options(),
        ]);
    }

    /**
     * Add an article to a vehicle.
     */
    public function store(SaveVehicleItemRequest $request, Vehicle $vehicle, #[CurrentUser] User $user, TrackVehicleItem $trackVehicleItem): RedirectResponse
    {
        $trackVehicleItem->save($vehicle->items()->make($request->item()), $user, VehicleItemEventType::Added);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Artículo agregado.']);

        return to_route('vehicles.items.index', $vehicle);
    }

    /**
     * Edit an article. The route binds it scoped to the vehicle.
     */
    public function update(SaveVehicleItemRequest $request, Vehicle $vehicle, VehicleItem $item, #[CurrentUser] User $user, TrackVehicleItem $trackVehicleItem): RedirectResponse
    {
        $trackVehicleItem->save($item->fill($request->item()), $user, VehicleItemEventType::Edited, $request->reason());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Artículo actualizado.']);

        return to_route('vehicles.items.index', $vehicle);
    }

    /**
     * Take an article out of its vehicle. It is not erased, and its history says who did it and why.
     */
    public function destroy(RetireEquipmentItemRequest $request, Vehicle $vehicle, VehicleItem $item, #[CurrentUser] User $user, TrackVehicleItem $trackVehicleItem): RedirectResponse
    {
        DB::transaction(function () use ($request, $item, $user, $trackVehicleItem): void {
            $trackVehicleItem->record($item, $user, VehicleItemEventType::Retired, $request->reason());
            $item->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Artículo dado de baja.']);

        return to_route('vehicles.items.index', $vehicle);
    }
}
