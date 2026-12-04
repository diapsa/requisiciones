<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveVehicleInspectionRequest;
use App\Models\Requisition;
use App\Models\User;
use App\Models\VehicleInspection;
use App\Services\VehicleInspections\SaveVehicleInspection;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class VehicleInspectionController extends Controller
{
    /**
     * Record the inspection of a vehicle the trip uses. SaveVehicleInspectionRequest checks the policy and the vehicle.
     */
    public function store(SaveVehicleInspectionRequest $request, Requisition $requisition, #[CurrentUser] User $user, SaveVehicleInspection $saveInspection): RedirectResponse
    {
        $inspection = $saveInspection->handle($requisition, new VehicleInspection, $user, $request->vehicleId(), $request->notes(), $request->points());

        $this->flashSaved($inspection);

        return to_route('requisitions.show', $requisition);
    }

    /**
     * Save the vehicle checked again: the same inspection with the new results.
     */
    public function update(SaveVehicleInspectionRequest $request, Requisition $requisition, VehicleInspection $vehicleInspection, #[CurrentUser] User $user, SaveVehicleInspection $saveInspection): RedirectResponse
    {
        $inspection = $saveInspection->handle($requisition, $vehicleInspection, $user, null, $request->notes(), $request->points());

        $this->flashSaved($inspection);

        return to_route('requisitions.show', $requisition);
    }

    /**
     * Confirm the save and, when something needs attention, say it is only a warning.
     */
    private function flashSaved(VehicleInspection $inspection): void
    {
        $attentionCount = $inspection->attentionCount();

        Inertia::flash('toast', $attentionCount === 0
            ? ['type' => 'success', 'message' => 'Se guardó la revisión del vehículo.']
            : ['type' => 'warning', 'message' => $attentionCount === 1
                ? 'Se guardó la revisión. Un punto requiere atención.'
                : "Se guardó la revisión. {$attentionCount} puntos requieren atención."]);
    }
}
