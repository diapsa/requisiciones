<?php

namespace App\Services\VehicleInspections;

use App\Enums\InspectionMoment;
use App\Enums\VehicleShot;
use App\Models\Requisition;
use App\Models\VehicleInspection;
use App\Models\VehicleInspectionShot;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * The photos of the vehicle taken when it leaves or comes back (docs/reglas-de-negocio.md#revisión-del-vehículo).
 * The files are stored before the transaction and deleted if it fails; the ones replaced or removed are deleted only
 * after it commits, so a failed save never loses a saved photo.
 */
class SaveInspectionShots
{
    /**
     * Store the new files on the private disk.
     *
     * @param  array{fixed: array<string, UploadedFile>, damage: list<UploadedFile>, removed_damage: list<int>}  $shots
     * @return array{fixed: array<string, string>, damage: list<string>, removed_damage: list<int>}
     *
     * @throws ValidationException
     */
    public function store(Requisition $requisition, array $shots): array
    {
        $directory = "vehicle-inspections/{$requisition->id}";
        $stored = ['fixed' => [], 'damage' => [], 'removed_damage' => $shots['removed_damage']];

        try {
            foreach ($shots['fixed'] as $shot => $file) {
                $stored['fixed'][$shot] = $this->put($file, $directory, "shots.{$shot}");
            }

            foreach ($shots['damage'] as $file) {
                $stored['damage'][] = $this->put($file, $directory, 'damage_photos');
            }
        } catch (Throwable $exception) {
            $this->discard($stored);

            throw $exception;
        }

        return $stored;
    }

    /**
     * Inside the transaction: a new shot replaces the saved one, the damage photos are added and the ones asked for are
     * removed, only from this inspection and this moment. Returns the files to delete once the transaction commits.
     *
     * @param  array{fixed: array<string, string>, damage: list<string>, removed_damage: list<int>}  $stored
     * @return list<string>
     *
     * @throws ValidationException
     */
    public function save(VehicleInspection $inspection, InspectionMoment $moment, array $stored): array
    {
        $saved = $inspection->shots()->where('moment', $moment)->get();
        $replacedPaths = [];

        foreach ($stored['fixed'] as $value => $path) {
            $shot = VehicleShot::from($value);
            $existing = $saved->first(fn (VehicleInspectionShot $saved): bool => $saved->shot === $shot);

            if ($existing === null) {
                $inspection->shots()->create(['moment' => $moment, 'shot' => $shot, 'path' => $path]);

                continue;
            }

            $replacedPaths[] = $existing->path;
            $existing->update(['path' => $path]);
        }

        $damage = $saved->filter(fn (VehicleInspectionShot $saved): bool => $saved->shot === VehicleShot::Damage);
        $removed = $damage->filter(fn (VehicleInspectionShot $saved): bool => in_array($saved->id, $stored['removed_damage'], true));

        if ($damage->count() - $removed->count() + count($stored['damage']) > VehicleInspectionShot::MaxDamagePhotos) {
            throw ValidationException::withMessages(['damage_photos' => self::tooManyDamagePhotosMessage()]);
        }

        foreach ($removed as $shot) {
            $replacedPaths[] = $shot->path;
            $shot->delete();
        }

        foreach ($stored['damage'] as $path) {
            $inspection->shots()->create(['moment' => $moment, 'shot' => VehicleShot::Damage, 'path' => $path]);
        }

        return $replacedPaths;
    }

    /**
     * Inside the transaction: the vehicle came back without damage, so its damage photos of that moment go away.
     * Returns the files to delete once the transaction commits.
     *
     * @return list<string>
     */
    public function removeDamage(VehicleInspection $inspection, InspectionMoment $moment): array
    {
        $damage = $inspection->shots()->where('moment', $moment)->where('shot', VehicleShot::Damage)->get();
        $inspection->shots()->whereKey($damage->modelKeys())->delete();

        return array_values($damage->map(fn (VehicleInspectionShot $shot): string => $shot->path)->all());
    }

    /**
     * Delete the files stored for a save that failed.
     *
     * @param  array{fixed: array<string, string>, damage: list<string>, removed_damage: list<int>}  $stored
     */
    public function discard(array $stored): void
    {
        $this->delete([...array_values($stored['fixed']), ...$stored['damage']]);
    }

    /**
     * @param  iterable<string>  $paths
     */
    public function delete(iterable $paths): void
    {
        $paths = [...$paths];

        if ($paths !== []) {
            Storage::disk(SaveVehicleInspection::PhotoDisk)->delete($paths);
        }
    }

    public static function tooManyDamagePhotosMessage(): string
    {
        return 'Se pueden subir hasta '.VehicleInspectionShot::MaxDamagePhotos.' fotos de daños.';
    }

    /**
     * @throws ValidationException
     */
    private function put(UploadedFile $file, string $directory, string $field): string
    {
        $path = $file->store($directory, SaveVehicleInspection::PhotoDisk);

        if ($path === false) {
            throw ValidationException::withMessages([$field => 'No se pudo guardar la foto. Intenta de nuevo.']);
        }

        return $path;
    }
}
