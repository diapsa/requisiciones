<?php

namespace App\Http\Controllers;

use App\Models\Requisition;
use App\Models\VehicleInspection;
use App\Models\VehicleInspectionItem;
use App\Services\VehicleInspections\SaveVehicleInspection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VehicleInspectionPhotoController extends Controller
{
    /**
     * Open the photo of a point in the browser, for whoever can see the requisition.
     * The route binds the inspection and the point scoped to the requisition, so another requisition's photo is not found.
     */
    public function show(Requisition $requisition, VehicleInspection $vehicleInspection, VehicleInspectionItem $item): StreamedResponse
    {
        Gate::authorize('view', $vehicleInspection);

        $disk = Storage::disk(SaveVehicleInspection::PhotoDisk);

        abort_if($item->photo_path === null || ! $disk->exists($item->photo_path), 404);

        $extension = pathinfo($item->photo_path, PATHINFO_EXTENSION);

        return $disk->response($item->photo_path, "revision-{$requisition->number}-{$item->check_point->value}.{$extension}");
    }
}
