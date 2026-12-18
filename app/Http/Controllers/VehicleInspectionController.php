<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignVehicleInspectorRequest;
use App\Http\Requests\SaveVehicleInspectionRequest;
use App\Models\Requisition;
use App\Models\User;
use App\Models\VehicleInspection;
use App\Services\VehicleInspections\AssignVehicleInspector;
use App\Services\VehicleInspections\SaveVehicleInspection;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class VehicleInspectionController extends Controller
{
    /**
     * The requester names who checks a vehicle of the trip; the inspection stays pending until that person fills it in.
     */
    public function store(AssignVehicleInspectorRequest $request, Requisition $requisition, #[CurrentUser] User $user, AssignVehicleInspector $assignInspector): RedirectResponse
    {
        $inspector = $request->inspector();
        $assignInspector->handle($requisition, new VehicleInspection, $user, $inspector, $request->vehicleId());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$inspector->name} quedó a cargo de la revisión del vehículo."]);

        return to_route('requisitions.show', $requisition);
    }

    /**
     * The person responsible saves the checklist: the first time, or when checking the vehicle again.
     */
    public function update(SaveVehicleInspectionRequest $request, Requisition $requisition, VehicleInspection $vehicleInspection, #[CurrentUser] User $user, SaveVehicleInspection $saveInspection): RedirectResponse
    {
        $inspection = $saveInspection->handle($requisition, $vehicleInspection, $user, $request->departure(), $request->notes(), $request->points(), $request->articles(), $request->shots());
        $attentionCount = $inspection->attentionCount();

        Inertia::flash('toast', $attentionCount === 0
            ? ['type' => 'success', 'message' => 'Se guardó la revisión del vehículo.']
            : ['type' => 'warning', 'message' => $attentionCount === 1
                ? 'Se guardó la revisión. Un punto requiere atención.'
                : "Se guardó la revisión. {$attentionCount} puntos requieren atención."]);

        return to_route('requisitions.show', $requisition);
    }
}
