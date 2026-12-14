<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveScheduledServiceRequest;
use App\Models\ScheduledService;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ScheduledServiceController extends Controller
{
    /**
     * Schedule a service of the vehicle.
     */
    public function store(SaveScheduledServiceRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $vehicle->scheduledServices()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Servicio programado.']);

        return to_route('vehicles.maintenances.index', $vehicle);
    }

    /**
     * Change how often the service is due or when it was last done.
     */
    public function update(SaveScheduledServiceRequest $request, Vehicle $vehicle, ScheduledService $scheduledService): RedirectResponse
    {
        $scheduledService->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Servicio actualizado.']);

        return to_route('vehicles.maintenances.index', $vehicle);
    }

    /**
     * Stop scheduling the service; the maintenances in which it was done stay in the history.
     */
    public function destroy(Vehicle $vehicle, ScheduledService $scheduledService): RedirectResponse
    {
        $scheduledService->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Servicio eliminado.']);

        return to_route('vehicles.maintenances.index', $vehicle);
    }
}
