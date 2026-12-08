<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecordVehicleArrivalRequest;
use App\Models\Requisition;
use App\Models\User;
use App\Models\VehicleInspection;
use App\Services\VehicleInspections\RecordVehicleArrival;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class VehicleInspectionArrivalController extends Controller
{
    /**
     * Record how the vehicle comes back and say how much was driven.
     */
    public function update(RecordVehicleArrivalRequest $request, Requisition $requisition, VehicleInspection $vehicleInspection, #[CurrentUser] User $user, RecordVehicleArrival $recordArrival): RedirectResponse
    {
        $inspection = $recordArrival->handle($requisition, $vehicleInspection, $user, $request->arrival(), $request->photo(), $request->removesPhoto());
        $distanceKm = $inspection->distanceKm();

        $message = $distanceKm === null
            ? 'Se registró el regreso.'
            : 'Se registró el regreso: '.number_format($distanceKm).' km recorridos.';

        Inertia::flash('toast', $inspection->arrival_damage === null
            ? ['type' => 'success', 'message' => $message]
            : ['type' => 'warning', 'message' => "{$message} El vehículo regresó con un daño."]);

        return to_route('requisitions.show', $requisition);
    }
}
