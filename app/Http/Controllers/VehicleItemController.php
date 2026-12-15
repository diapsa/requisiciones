<?php

namespace App\Http\Controllers;

use App\Enums\VehicleItemEventType;
use App\Enums\VehicleItemStatus;
use App\Http\Requests\RetireEquipmentItemRequest;
use App\Http\Requests\SaveVehicleItemRequest;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleItem;
use App\Models\VehicleItemEvent;
use App\Services\Equipment\ListHistorySubjects;
use App\Services\Vehicles\AddVehicleItem;
use App\Services\Vehicles\TrackVehicleItem;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class VehicleItemController extends Controller
{
    /**
     * What a vehicle carries and everything that has happened to it, the most recent first, a page at a time and, when
     * asked, only what happened to one article.
     */
    public function index(Request $request, Vehicle $vehicle, ListHistorySubjects $listHistorySubjects): Response
    {
        $history = $listHistorySubjects->handle($vehicle->itemEvents(), 'vehicle_item_id', $request->string('history')->toString(), null);

        return Inertia::render('vehicles/inventory', [
            'vehicle' => $vehicle->header(),
            'items' => $vehicle->items()
                ->orderBy('name')
                ->orderBy('number')
                ->get()
                ->map(fn (VehicleItem $item): array => $item->only(['id', 'name', 'number', 'serial_number', 'status', 'comments'])),
            'events' => $vehicle->itemEvents()
                ->with(['user:id,name', 'vehicleInspection.requisition.requester:id,name'])
                ->when($history['item_id'] !== null, fn (Builder $query) => $query->where('vehicle_item_id', $history['item_id']))
                ->latest('id')
                ->paginate(self::PER_PAGE, pageName: ListHistorySubjects::PageName)
                ->withQueryString()
                ->fragment('history')
                ->through(function (VehicleItemEvent $event): array {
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
            'historySubject' => $history['subject'],
            'historySubjects' => $history['subjects'],
        ]);
    }

    /**
     * Add an article to a vehicle, or several of the same: each piece has its own status and history.
     */
    public function store(SaveVehicleItemRequest $request, Vehicle $vehicle, #[CurrentUser] User $user, AddVehicleItem $addVehicleItem): RedirectResponse
    {
        $quantity = $request->integer('quantity');
        $addVehicleItem->handle($vehicle, $user, $request->string('name')->toString(), $quantity, $request->item());

        Inertia::flash('toast', ['type' => 'success', 'message' => $quantity === 1 ? 'Artículo agregado.' : "Se agregaron {$quantity} piezas."]);

        return to_route('vehicles.items.index', $vehicle);
    }

    /**
     * Edit a piece of an article. The name and how many pieces there are belong to the whole article; the new ones start
     * in good condition. The route binds it scoped to the vehicle.
     */
    public function update(SaveVehicleItemRequest $request, Vehicle $vehicle, VehicleItem $item, #[CurrentUser] User $user, TrackVehicleItem $trackVehicleItem, AddVehicleItem $addVehicleItem): RedirectResponse
    {
        DB::transaction(function () use ($request, $vehicle, $item, $user, $trackVehicleItem, $addVehicleItem): void {
            $otherPieces = $item->pieces()->whereKeyNot($item->id)->get();
            $trackVehicleItem->save($item->fill($request->item()), $user, VehicleItemEventType::Edited, $request->reason());

            foreach ($otherPieces as $piece) {
                $trackVehicleItem->save($piece->fill(['name' => $item->name]), $user, VehicleItemEventType::Edited);
            }

            $added = $request->integer('quantity') - $otherPieces->count() - 1;

            if ($added > 0) {
                $addVehicleItem->handle($vehicle, $user, $item->name, $added, ['status' => VehicleItemStatus::Good]);
            }
        });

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
