<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Services\Equipment\SaveEquipment;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EquipmentCalibrationController extends Controller
{
    /**
     * Open the calibration of an equipment in the browser.
     */
    public function show(Equipment $equipment): StreamedResponse
    {
        $disk = Storage::disk(SaveEquipment::CalibrationDisk);
        $path = $equipment->calibration_path;

        abort_if($path === null || ! $disk->exists($path), 404);

        $extension = pathinfo($path, PATHINFO_EXTENSION);

        return $disk->response($path, "calibracion-{$equipment->id}.{$extension}");
    }
}
