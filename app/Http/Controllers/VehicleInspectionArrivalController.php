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
     * Record the odometer when the vehicle comes back and say how much was driven.
     */
    public function update(RecordVehicleArrivalRequest $request, Requisition $requisition, VehicleInspection $vehicleInspection, #[CurrentUser] User $user, RecordVehicleArrival $recordArrival): RedirectResponse
    {
        $inspection = $recordArrival->handle($requisition, $vehicleInspection, $user, $request->arrivalKm());
        $distanceKm = $inspection->distanceKm();

        Inertia::flash('toast', ['type' => 'success', 'message' => $distanceKm === null
            ? 'Se registró el kilometraje de llegada.'
            : 'Se registró la llegada: '.number_format($distanceKm).' km recorridos.']);

        return to_route('requisitions.show', $requisition);
    }
}
