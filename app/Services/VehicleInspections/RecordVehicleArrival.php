<?php

namespace App\Services\VehicleInspections;

use App\Enums\FuelLevel;
use App\Enums\InspectionMoment;
use App\Enums\VehicleItemStatus;
use App\Models\Requisition;
use App\Models\User;
use App\Models\VehicleInspection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Throwable;

class RecordVehicleArrival
{
    public function __construct(private CheckVehicleItems $checkVehicleItems, private SaveInspectionShots $saveShots) {}

    /**
     * Save how the vehicle comes back: the odometer, from which the distance driven is calculated, the fuel, any
     * damage, what it carries and its photos (docs/reglas-de-negocio.md#revisión-del-vehículo). Recording it again
     * corrects it; without damage, the damage photos of the return are deleted.
     *
     * @param  array{arrival_km: int, arrival_fuel_level: FuelLevel, arrival_damage: string|null}  $arrival
     * @param  array{fixed: array<string, UploadedFile>, damage: list<UploadedFile>, removed_damage: list<int>}  $shots
     * @param  array<int, array{status: VehicleItemStatus, comment: string|null}>  $articles  By the id of the vehicle item.
     */
    public function handle(Requisition $requisition, VehicleInspection $inspection, User $user, array $arrival, array $shots, array $articles): VehicleInspection
    {
        $storedShots = $this->saveShots->store($requisition, $shots);
        $replacedShotPaths = [];

        try {
            $inspection = DB::transaction(function () use ($requisition, $inspection, $user, $arrival, $storedShots, $articles, &$replacedShotPaths): VehicleInspection {
                $requisition = $requisition->lockForOpenMutation();

                if (! $requisition->acceptsVehicleInspections()) {
                    throw ValidationException::withMessages(['requisition' => 'La revisión del vehículo ya no se puede cambiar en esta requisición.']);
                }

                $inspection = $requisition->vehicleInspections()->whereKey($inspection->getKey())->firstOrFail();
                Gate::forUser($user)->authorize('recordArrival', $inspection);

                if ($inspection->isPending()) {
                    throw ValidationException::withMessages(['arrival_km' => 'Primero se llena la revisión con el kilometraje de salida.']);
                }

                $inspection->fill($arrival)->ensureOdometerGoesUp();
                $inspection->update(['arrived_at' => now()]);
                $this->checkVehicleItems->arrival($inspection, $user, $articles);

                $replacedShotPaths = $this->saveShots->save($inspection, InspectionMoment::Arrival, $storedShots);

                if ($inspection->arrival_damage === null) {
                    $replacedShotPaths = [...$replacedShotPaths, ...$this->saveShots->removeDamage($inspection, InspectionMoment::Arrival)];
                }

                return $inspection;
            });
        } catch (Throwable $exception) {
            $this->saveShots->discard($storedShots);

            throw $exception;
        }

        $this->saveShots->delete($replacedShotPaths);

        return $inspection;
    }
}
