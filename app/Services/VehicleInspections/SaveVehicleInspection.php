<?php

namespace App\Services\VehicleInspections;

use App\Enums\FuelLevel;
use App\Enums\InspectionMoment;
use App\Enums\InspectionResult;
use App\Enums\VehicleCheckPoint;
use App\Enums\VehicleItemStatus;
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

    public function __construct(private CheckVehicleItems $checkVehicleItems, private SaveInspectionShots $saveShots) {}

    /**
     * The person responsible saves every point of the checklist, the first time or when checking the vehicle again
     * (docs/reglas-de-negocio.md#revisión-del-vehículo). A new photo replaces the previous one, and a removed photo is
     * deleted. The photos of the vehicle are saved with it (SaveInspectionShots). The inspection never blocks the
     * requisition: points that need attention are only highlighted to whoever authorizes it.
     *
     * @param  array{departure_km: int, departure_fuel_level: FuelLevel}  $departure
     * @param  array<string, array{result: InspectionResult, comment: string|null, photo: UploadedFile|null, remove_photo: bool}>  $points
     * @param  array<int, array{status: VehicleItemStatus, comment: string|null}>  $articles  By the id of the vehicle item.
     * @param  array{fixed: array<string, UploadedFile>, damage: list<UploadedFile>, removed_damage: list<int>}  $shots
     */
    public function handle(Requisition $requisition, VehicleInspection $inspection, User $inspector, array $departure, ?string $notes, array $points, array $articles, array $shots): VehicleInspection
    {
        $directory = "vehicle-inspections/{$requisition->id}";
        $storedShots = $this->saveShots->store($requisition, $shots);
        $newPhotoPaths = [];

        foreach ($points as $point => $data) {
            if ($data['photo'] !== null) {
                $newPhotoPaths[$point] = $data['photo']->store($directory, self::PhotoDisk) ?: null;
            }
        }

        $previousPhotoPaths = [];
        $replacedShotPaths = [];

        try {
            $inspection = DB::transaction(function () use ($requisition, $inspection, $inspector, $departure, $notes, $points, $articles, $newPhotoPaths, $storedShots, &$previousPhotoPaths, &$replacedShotPaths): VehicleInspection {
                $requisition = $requisition->lockForOpenMutation();

                if (! $requisition->acceptsVehicleInspections()) {
                    throw ValidationException::withMessages(['requisition' => 'La revisión del vehículo ya no se puede cambiar en esta requisición.']);
                }

                $inspection = $requisition->vehicleInspections()->whereKey($inspection->getKey())->firstOrFail();
                Gate::forUser($inspector)->authorize('update', $inspection);

                $inspection->fill($departure)->ensureOdometerGoesUp();
                $inspection->fill([
                    'notes' => $notes,
                    'inspected_at' => now(),
                ])->save();

                $items = $inspection->items()->get()->keyBy(fn ($item): string => $item->check_point->value);

                foreach (VehicleCheckPoint::asked() as $checkPoint) {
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

                $this->checkVehicleItems->departure($inspection, $inspector, $articles);
                $replacedShotPaths = $this->saveShots->save($inspection, InspectionMoment::Departure, $storedShots);

                // The checklist no longer asks about these points, so nobody could correct them. The answers about what the
                // vehicle carries stay until its inventory is checked.
                foreach ($items as $item) {
                    $isReplaced = $item->check_point->isInventory()
                        ? $inspection->itemChecks->isNotEmpty()
                        : ! $item->check_point->isAsked();

                    if ($isReplaced) {
                        if ($item->photo_path !== null) {
                            $previousPhotoPaths[] = $item->photo_path;
                        }

                        $item->delete();
                    }
                }

                return $inspection;
            });
        } catch (Throwable $exception) {
            Storage::disk(self::PhotoDisk)->delete(array_values(array_filter($newPhotoPaths)));
            $this->saveShots->discard($storedShots);

            throw $exception;
        }

        $keptPhotoPaths = $inspection->items()->whereNotNull('photo_path')->pluck('photo_path')->all();
        Storage::disk(self::PhotoDisk)->delete(array_values(array_diff($previousPhotoPaths, $keptPhotoPaths)));
        $this->saveShots->delete($replacedShotPaths);

        return $inspection;
    }
}
