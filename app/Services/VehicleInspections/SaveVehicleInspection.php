<?php

namespace App\Services\VehicleInspections;

use App\Enums\FuelLevel;
use App\Enums\InspectionResult;
use App\Enums\VehicleCheckPoint;
use App\Models\Requisition;
use App\Models\User;
use App\Models\VehicleInspection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class SaveVehicleInspection
{
    /**
     * Private disk where the photos are kept; they are only served through VehicleInspectionPhotoController.
     */
    public const string PhotoDisk = 'local';

    /**
     * The person responsible saves the 17 points of the checklist, the first time or when checking the vehicle again
     * (docs/reglas-de-negocio.md#revisión-del-vehículo). A new photo replaces the previous one, and a removed photo is
     * deleted. The inspection never blocks the requisition: points that need attention are only highlighted to whoever
     * authorizes it.
     *
     * @param  array{departure_km: int, departure_fuel_level: FuelLevel}  $departure
     * @param  array<string, array{result: InspectionResult, comment: string|null, photo: UploadedFile|null, remove_photo: bool}>  $points
     */
    public function handle(Requisition $requisition, VehicleInspection $inspection, User $inspector, array $departure, ?string $notes, array $points): VehicleInspection
    {
        $directory = "vehicle-inspections/{$requisition->id}";
        $newPhotoPaths = [];

        foreach ($points as $point => $data) {
            if ($data['photo'] !== null) {
                $newPhotoPaths[$point] = $data['photo']->store($directory, self::PhotoDisk) ?: null;
            }
        }

        $previousPhotoPaths = [];

        try {
            $inspection = DB::transaction(function () use ($requisition, $inspection, $inspector, $departure, $notes, $points, $newPhotoPaths, &$previousPhotoPaths): VehicleInspection {
                $requisition = $requisition->lockForOpenMutation();

                if (! $requisition->acceptsVehicleInspections()) {
                    throw ValidationException::withMessages(['requisition' => 'La revisión del vehículo ya no se puede cambiar en esta requisición.']);
                }

                $inspection = $requisition->vehicleInspections()->whereKey($inspection->getKey())->firstOrFail();
                Gate::forUser($inspector)->authorize('update', $inspection);

                if ($inspection->arrival_km !== null && $departure['departure_km'] > $inspection->arrival_km) {
                    throw ValidationException::withMessages(['departure_km' => 'El kilometraje de salida no puede ser mayor que el de llegada.']);
                }

                $inspection->fill([
                    ...$departure,
                    'notes' => $notes,
                    'inspected_at' => now(),
                ])->save();

                $items = $inspection->items()->get()->keyBy(fn ($item): string => $item->check_point->value);

                foreach (VehicleCheckPoint::cases() as $checkPoint) {
                    $data = $points[$checkPoint->value];
                    $item = $items->get($checkPoint->value) ?? $inspection->items()->make(['check_point' => $checkPoint]);
                    $previousPhotoPath = $item->photo_path;

                    if ($previousPhotoPath !== null) {
                        $previousPhotoPaths[] = $previousPhotoPath;
                    }

                    $item->fill([
                        'result' => $data['result'],
                        'comment' => $data['comment'],
                        'photo_path' => $newPhotoPaths[$checkPoint->value] ?? ($data['remove_photo'] ? null : $previousPhotoPath),
                    ])->save();
                }

                return $inspection;
            });
        } catch (Throwable $exception) {
            Storage::disk(self::PhotoDisk)->delete(array_values(array_filter($newPhotoPaths)));

            throw $exception;
        }

        $keptPhotoPaths = $inspection->items()->whereNotNull('photo_path')->pluck('photo_path')->all();
        Storage::disk(self::PhotoDisk)->delete(array_values(array_diff($previousPhotoPaths, $keptPhotoPaths)));

        return $inspection;
    }
}
