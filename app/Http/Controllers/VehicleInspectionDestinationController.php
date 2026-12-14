<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecordVehicleDestinationRequest;
use App\Models\Requisition;
use App\Models\User;
use App\Models\VehicleInspection;
use App\Services\VehicleInspections\RecordVehicleDestination;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class VehicleInspectionDestinationController extends Controller
{
    /**
     * Record the odometer at the destination and say how much was driven there or, until they leave, to get there.
     */
    public function update(RecordVehicleDestinationRequest $request, Requisition $requisition, VehicleInspection $vehicleInspection, #[CurrentUser] User $user, RecordVehicleDestination $recordDestination): RedirectResponse
    {
        $inspection = $recordDestination->handle($requisition, $vehicleInspection, $user, $request->readings());
        $localKm = $inspection->localKm();
        $outboundKm = $inspection->outboundKm();

        Inertia::flash('toast', ['type' => 'success', 'message' => match (true) {
            $localKm !== null => 'Se registró el destino: '.number_format($localKm).' km de movimientos ahí.',
            $outboundKm !== null => 'Se registró la llegada al destino: '.number_format($outboundKm).' km de ida.',
            default => 'Se registró la salida del destino.',
        }]);

        return to_route('requisitions.show', $requisition);
    }
}
