<?php

namespace App\Services\Equipment;

use App\Enums\EquipmentEventType;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SaveEquipment
{
    /**
     * Private disk where the calibrations are kept; they are only served through EquipmentCalibrationController.
     */
    public const string CalibrationDisk = 'local';

    public function __construct(private TrackEquipment $trackEquipment) {}

    /**
     * Save a new equipment or edit a saved one. A new calibration file replaces the previous one; without a new one,
     * the saved file stays.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(Equipment $equipment, array $attributes, ?UploadedFile $calibration, User $user, ?string $reason): Equipment
    {
        $disk = Storage::disk(self::CalibrationDisk);
        $previousPath = $equipment->calibration_path;
        $newPath = $calibration?->store('equipment-calibrations', self::CalibrationDisk) ?: null;

        try {
            $equipment->fill([...$attributes, 'calibration_path' => $newPath ?? $previousPath]);
            $this->trackEquipment->save($equipment, $user, $equipment->exists ? EquipmentEventType::Edited : EquipmentEventType::Added, $reason);
        } catch (Throwable $exception) {
            if ($newPath !== null) {
                $disk->delete($newPath);
            }

            throw $exception;
        }

        if ($newPath !== null && $previousPath !== null) {
            $disk->delete($previousPath);
        }

        return $equipment;
    }
}
