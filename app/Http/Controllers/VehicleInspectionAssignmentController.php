<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignVehicleInspectorRequest;
use App\Models\Requisition;
use App\Models\User;
use App\Models\VehicleInspection;
use App\Services\VehicleInspections\AssignVehicleInspector;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class VehicleInspectionAssignmentController extends Controller
{
    /**
     * Change who checks the vehicle while the checklist is still pending.
     */
    public function update(AssignVehicleInspectorRequest $request, Requisition $requisition, VehicleInspection $vehicleInspection, #[CurrentUser] User $user, AssignVehicleInspector $assignInspector): RedirectResponse
    {
        $inspector = $request->inspector();
        $assignInspector->handle($requisition, $vehicleInspection, $user, $inspector, $vehicleInspection->vehicle_id);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Ahora {$inspector->name} está a cargo de la revisión del vehículo."]);

        return to_route('requisitions.show', $requisition);
    }
}
