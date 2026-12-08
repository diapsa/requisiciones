<?php

namespace App\Http\Controllers;

use App\Models\Requisition;
use App\Models\VehicleInspection;
use App\Services\VehicleInspections\SaveVehicleInspection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VehicleArrivalPhotoController extends Controller
{
    /**
     * Open the photo of the damage the vehicle came back with, for whoever can see the requisition.
     * The route binds the inspection scoped to the requisition, so another requisition's photo is not found.
     */
    public function show(Requisition $requisition, VehicleInspection $vehicleInspection): StreamedResponse
    {
        Gate::authorize('view', $vehicleInspection);

        $disk = Storage::disk(SaveVehicleInspection::PhotoDisk);
        $path = $vehicleInspection->arrival_photo_path;

        abort_if($path === null || ! $disk->exists($path), 404);

        $extension = pathinfo($path, PATHINFO_EXTENSION);

        return $disk->response($path, "llegada-{$requisition->number}.{$extension}");
    }
}
