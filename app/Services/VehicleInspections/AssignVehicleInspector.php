<?php

namespace App\Services\VehicleInspections;

use App\Models\Requisition;
use App\Models\User;
use App\Models\VehicleInspection;
use App\Notifications\VehicleInspectionAssigned;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AssignVehicleInspector
{
    /**
     * Name who checks a vehicle of the trip, which leaves its inspection pending, or change that person while it is
     * still pending (docs/reglas-de-negocio.md#revisión-del-vehículo). The new person responsible gets an email,
     * unless the requester named themselves.
     */
    public function handle(Requisition $requisition, VehicleInspection $inspection, User $assigner, User $inspector, int $vehicleId): VehicleInspection
    {
        $inspection = DB::transaction(function () use ($requisition, $inspection, $assigner, $inspector, $vehicleId): VehicleInspection {
            $requisition = $requisition->lockForOpenMutation();

            if (! $requisition->acceptsVehicleInspections()) {
                throw ValidationException::withMessages(['requisition' => 'La revisión del vehículo ya no se puede cambiar en esta requisición.']);
            }

            if ($inspection->exists) {
                $inspection = $requisition->vehicleInspections()->whereKey($inspection->getKey())->firstOrFail();
                Gate::forUser($assigner)->authorize('reassign', $inspection);

                if (! $inspection->isPending()) {
                    throw ValidationException::withMessages(['inspector_id' => 'La revisión ya está hecha; ya no se cambia el responsable.']);
                }
            } else {
                Gate::forUser($assigner)->authorize('create', [VehicleInspection::class, $requisition]);
                $inspection->requisition_id = $requisition->id;
                $inspection->vehicle_id = $vehicleId;
            }

            $inspection->fill([
                'inspector_id' => $inspector->id,
                'assigned_by' => $assigner->id,
            ])->save();

            return $inspection;
        });

        $isNewInspector = $inspection->wasRecentlyCreated || $inspection->wasChanged('inspector_id');

        if ($isNewInspector && $inspector->id !== $assigner->id) {
            $this->notify($inspection, $assigner, $inspector);
        }

        return $inspection;
    }

    /**
     * A failed email does not undo the assignment: the person still sees it on their dashboard.
     */
    private function notify(VehicleInspection $inspection, User $assigner, User $inspector): void
    {
        try {
            $inspector->notify(new VehicleInspectionAssigned($inspection, $assigner));
        } catch (TransportExceptionInterface $exception) {
            report($exception);
        }
    }
}
