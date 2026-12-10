<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecordVehicleArrivalRequest;
use App\Models\Requisition;
use App\Models\User;
use App\Models\VehicleInspection;
use App\Models\VehicleItemCheck;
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
        $inspection = $recordArrival->handle($requisition, $vehicleInspection, $user, $request->arrival(), $request->photo(), $request->removesPhoto(), $request->articles());
        $distanceKm = $inspection->distanceKm();

        $message = $distanceKm === null
            ? 'Se registró el regreso.'
            : 'Se registró el regreso: '.number_format($distanceKm).' km recorridos.';

        $lostCount = $inspection->itemChecks()->get()->filter(fn (VehicleItemCheck $check): bool => $check->wentWrongOnTheTrip())->count();

        if ($inspection->arrival_damage !== null) {
            $message .= ' El vehículo regresó con un daño.';
        }

        if ($lostCount > 0) {
            $message .= $lostCount === 1
                ? ' Un artículo de su inventario regresó en mala condición o falta.'
                : " {$lostCount} artículos de su inventario regresaron en mala condición o faltan.";
        }

        Inertia::flash('toast', ['type' => $inspection->arrival_damage === null && $lostCount === 0 ? 'success' : 'warning', 'message' => $message]);

        return to_route('requisitions.show', $requisition);
    }
}
