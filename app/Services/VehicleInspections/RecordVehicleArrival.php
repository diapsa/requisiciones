<?php

namespace App\Services\VehicleInspections;

use App\Enums\FuelLevel;
use App\Models\Requisition;
use App\Models\User;
use App\Models\VehicleInspection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class RecordVehicleArrival
{
    /**
     * Save how the vehicle comes back: the odometer, from which the distance driven is calculated, the fuel and any
     * damage with its photo (docs/reglas-de-negocio.md#revisión-del-vehículo). Recording it again corrects it, and a
     * photo that is replaced or removed is deleted.
     *
     * @param  array{arrival_km: int, arrival_fuel_level: FuelLevel, arrival_damage: string|null}  $arrival
     */
    public function handle(Requisition $requisition, VehicleInspection $inspection, User $user, array $arrival, ?UploadedFile $photo, bool $removesPhoto): VehicleInspection
    {
        $disk = Storage::disk(SaveVehicleInspection::PhotoDisk);
        $newPhotoPath = $photo?->store("vehicle-inspections/{$requisition->id}", SaveVehicleInspection::PhotoDisk) ?: null;
        $previousPhotoPath = null;

        try {
            $inspection = DB::transaction(function () use ($requisition, $inspection, $user, $arrival, $newPhotoPath, $removesPhoto, &$previousPhotoPath): VehicleInspection {
                $requisition = $requisition->lockForOpenMutation();

                if (! $requisition->acceptsVehicleInspections()) {
                    throw ValidationException::withMessages(['requisition' => 'La revisión del vehículo ya no se puede cambiar en esta requisición.']);
                }

                $inspection = $requisition->vehicleInspections()->whereKey($inspection->getKey())->firstOrFail();
                Gate::forUser($user)->authorize('recordArrival', $inspection);

                if ($inspection->isPending()) {
                    throw ValidationException::withMessages(['arrival_km' => 'Primero se llena la revisión con el kilometraje de salida.']);
                }

                $previousPhotoPath = $inspection->arrival_photo_path;

                $inspection->fill($arrival)->ensureOdometerGoesUp();
                $inspection->update([
                    'arrival_photo_path' => $newPhotoPath ?? ($removesPhoto ? null : $previousPhotoPath),
                    'arrived_at' => now(),
                ]);

                return $inspection;
            });
        } catch (Throwable $exception) {
            if ($newPhotoPath !== null) {
                $disk->delete($newPhotoPath);
            }

            throw $exception;
        }

        if ($previousPhotoPath !== null && $previousPhotoPath !== $inspection->arrival_photo_path) {
            $disk->delete($previousPhotoPath);
        }

        return $inspection;
    }
}
