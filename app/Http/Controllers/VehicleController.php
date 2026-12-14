<?php

namespace App\Http\Controllers;

use App\Enums\VehicleItemStatus;
use App\Http\Requests\StoreVehicleRequest;
use App\Http\Requests\UpdateVehicleRequest;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Models\Vehicle;
use App\Services\Requisitions\ListBookings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class VehicleController extends Controller
{
    /**
     * Show the vehicles catalog, active vehicles first, with how many requisitions use each one, the trips that have it
     * occupied, the services that are close or overdue, when its insurance and verification expire and how many of its
     * articles are broken or missing.
     */
    public function index(ListBookings $listBookings): Response
    {
        $bookings = $listBookings->ofVehicles();

        return Inertia::render('vehicles/index', [
            'vehicles' => Vehicle::query()
                ->select(['id', 'model', 'plate_number', 'tank_capacity_liters', 'km_per_liter', 'is_active', 'insurance_expires_on', 'verification_expires_on'])
                ->with(Vehicle::ServiceRelations)
                ->withCount(['maintenances', 'scheduledServices', 'items', 'itemEvents', 'items as items_to_replace_count' => fn (Builder $query) => $query->whereIn('status', VehicleItemStatus::unusable())])
                ->addSelect(['requisitions_count' => Requisition::withTrashed()
                    ->selectRaw('count(*)')
                    ->where(fn (Builder $query) => $query
                        ->whereColumn('requisitions.vehicle_id', 'vehicles.id')
                        ->orWhereExists(RequisitionItem::query()
                            ->whereColumn('requisition_items.requisition_id', 'requisitions.id')
                            ->whereColumn('requisition_items.vehicle_id', 'vehicles.id')))])
                ->orderByDesc('is_active')
                ->orderBy('model')
                ->get()
                ->map(fn (Vehicle $vehicle): array => [
                    ...$vehicle->only(['id', 'model', 'plate_number', 'tank_capacity_liters', 'km_per_liter', 'is_active', 'requisitions_count', 'maintenances_count', 'scheduled_services_count', 'items_count', 'item_events_count', 'items_to_replace_count']),
                    'bookings' => $bookings[$vehicle->id] ?? [],
                    'service_warnings' => $vehicle->is_active ? $vehicle->serviceWarnings() : [],
                    'insurance_expires_on' => $vehicle->insurance_expires_on?->toDateString(),
                    'verification_expires_on' => $vehicle->verification_expires_on?->toDateString(),
                    'document_warnings' => $vehicle->is_active ? $vehicle->documentWarnings() : [],
                ]),
        ]);
    }

    /**
     * Store a new vehicle with the articles every one starts with.
     */
    public function store(StoreVehicleRequest $request): RedirectResponse
    {
        DB::transaction(fn () => Vehicle::query()->create($request->validated())->addFirstItems());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Vehículo creado.']);

        return to_route('vehicles.index');
    }

    /**
     * Update a vehicle. Requisition items keep their own copy of the tank and efficiency figures.
     */
    public function update(UpdateVehicleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $vehicle->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Vehículo actualizado.']);

        return to_route('vehicles.index');
    }

    /**
     * Delete a vehicle without requisition items, inspections, maintenances or changes in its inventory; a used one can only be deactivated.
     */
    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        if ($vehicle->requisitions()->withTrashed()->exists() || $vehicle->requisitionItems()->exists() || $vehicle->inspections()->exists() || $vehicle->maintenances()->exists() || $vehicle->itemEvents()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No se puede eliminar: el vehículo ya tiene requisiciones, revisiones, mantenimientos o cambios en su inventario. Desactívalo en su lugar.']);

            return to_route('vehicles.index');
        }

        $vehicle->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Vehículo eliminado.']);

        return to_route('vehicles.index');
    }
}
