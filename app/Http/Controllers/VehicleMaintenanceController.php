<?php

namespace App\Http\Controllers;

use App\Enums\MaintenanceType;
use App\Http\Requests\SaveVehicleMaintenanceRequest;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleMaintenance;
use App\Services\Vehicles\SaveVehicleMaintenance;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class VehicleMaintenanceController extends Controller
{
    /**
     * The scheduled services of a vehicle, the most urgent first, and its maintenance history, the most recent first.
     */
    public function index(Vehicle $vehicle): Response
    {
        return Inertia::render('vehicles/maintenances', [
            'vehicle' => [
                ...$vehicle->only(['id', 'model', 'plate_number']),
                'current_km' => $vehicle->currentKm(),
            ],
            'services' => $vehicle->serviceSchedule(),
            'maintenances' => $vehicle->maintenances()
                ->with(['registeredBy:id,name', 'scheduledServices' => fn (BelongsToMany $services) => $services->orderBy('name')])
                ->latest('performed_on')
                ->latest('id')
                ->get()
                ->map(fn (VehicleMaintenance $maintenance): array => [
                    'id' => $maintenance->id,
                    'type' => $maintenance->type->value,
                    'type_label' => $maintenance->type->label(),
                    'performed_on' => $maintenance->performed_on->toDateString(),
                    'odometer_km' => $maintenance->odometer_km,
                    'description' => $maintenance->description,
                    'workshop' => $maintenance->workshop,
                    'cost' => $maintenance->cost,
                    'has_receipt' => $maintenance->receipt_path !== null,
                    'services' => $maintenance->scheduledServices->map->only(['id', 'name']),
                    'registered_by' => $maintenance->registeredBy?->name,
                ]),
            'types' => MaintenanceType::options(),
        ]);
    }

    /**
     * Register a maintenance.
     */
    public function store(SaveVehicleMaintenanceRequest $request, Vehicle $vehicle, #[CurrentUser] User $user, SaveVehicleMaintenance $saveMaintenance): RedirectResponse
    {
        $maintenance = $vehicle->maintenances()->make(['registered_by' => $user->id]);
        $saveMaintenance->handle($maintenance, $request->maintenance(), $request->scheduledServiceIds(), $request->receipt());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Mantenimiento registrado.']);

        return to_route('vehicles.maintenances.index', $vehicle);
    }

    /**
     * Correct a maintenance.
     */
    public function update(SaveVehicleMaintenanceRequest $request, Vehicle $vehicle, VehicleMaintenance $maintenance, SaveVehicleMaintenance $saveMaintenance): RedirectResponse
    {
        $saveMaintenance->handle($maintenance, $request->maintenance(), $request->scheduledServiceIds(), $request->receipt());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Mantenimiento actualizado.']);

        return to_route('vehicles.maintenances.index', $vehicle);
    }

    /**
     * Delete a maintenance registered by mistake, with its receipt.
     */
    public function destroy(Vehicle $vehicle, VehicleMaintenance $maintenance): RedirectResponse
    {
        $maintenance->delete();

        if ($maintenance->receipt_path !== null) {
            Storage::disk(SaveVehicleMaintenance::ReceiptDisk)->delete($maintenance->receipt_path);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Mantenimiento eliminado.']);

        return to_route('vehicles.maintenances.index', $vehicle);
    }
}
