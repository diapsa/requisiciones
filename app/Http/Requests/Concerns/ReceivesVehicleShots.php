<?php

namespace App\Http\Requests\Concerns;

use App\Enums\VehicleShot;
use App\Http\Requests\SaveVehicleInspectionRequest;
use App\Models\VehicleInspectionShot;
use App\Services\VehicleInspections\SaveInspectionShots;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;

/**
 * The part of a form that takes the photos of the vehicle when it leaves or comes back: one per required shot and up to
 * six of damage (docs/reglas-de-negocio.md#revisión-del-vehículo).
 */
trait ReceivesVehicleShots
{
    /**
     * The required shots are asked only the first time; after that a new one replaces the saved one.
     *
     * @return array<string, array<mixed>>
     */
    protected function shotRules(bool $requiresShots): array
    {
        $photo = ['file', 'mimes:jpg,jpeg,png,webp', 'max:'.SaveVehicleInspectionRequest::MaxPhotoKilobytes];

        $rules = [
            'shots' => ['nullable', 'array:'.implode(',', array_column(VehicleShot::required(), 'value'))],
            'damage_photos' => ['nullable', 'array', 'max:'.VehicleInspectionShot::MaxDamagePhotos],
            'damage_photos.*' => $photo,
            'remove_damage_photos' => ['nullable', 'array'],
            'remove_damage_photos.*' => ['integer'],
        ];

        foreach (VehicleShot::required() as $shot) {
            $rules["shots.{$shot->value}"] = [$requiresShots ? 'required' : 'nullable', ...$photo];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function shotMessages(): array
    {
        $messages = [
            'shots.array' => 'Envía las fotos del vehículo de nuevo.',
            'shots.*.file' => 'No se pudo subir la foto. Intenta de nuevo.',
            'shots.*.uploaded' => 'No se pudo subir la foto. Intenta de nuevo.',
            'shots.*.mimes' => 'La foto debe ser JPG, PNG o WEBP.',
            'shots.*.max' => 'La foto no puede pesar más de 10 MB.',
            'damage_photos.max' => SaveInspectionShots::tooManyDamagePhotosMessage(),
            'damage_photos.*.file' => 'No se pudo subir una foto del daño. Intenta de nuevo.',
            'damage_photos.*.uploaded' => 'No se pudo subir una foto del daño. Intenta de nuevo.',
            'damage_photos.*.mimes' => 'Las fotos del daño deben ser JPG, PNG o WEBP.',
            'damage_photos.*.max' => 'Cada foto del daño puede pesar hasta 10 MB.',
        ];

        foreach (VehicleShot::required() as $shot) {
            $messages["shots.{$shot->value}.required"] = $shot->missingMessage();
        }

        return $messages;
    }

    /**
     * The photos that came, by shot, and the saved damage photos to remove. Without damage, no damage photo is taken.
     *
     * @return array{fixed: array<string, UploadedFile>, damage: list<UploadedFile>, removed_damage: list<int>}
     */
    public function shots(bool $takesDamage = true): array
    {
        $fixed = [];

        foreach (VehicleShot::required() as $shot) {
            $file = $this->file("shots.{$shot->value}");

            if ($file instanceof UploadedFile) {
                $fixed[$shot->value] = $file;
            }
        }

        $damage = $takesDamage ? $this->file('damage_photos') : null;

        return [
            'fixed' => $fixed,
            'damage' => $damage === null ? [] : array_values(Arr::wrap($damage)),
            'removed_damage' => array_values(array_map(intval(...), $this->array('remove_damage_photos'))),
        ];
    }
}
