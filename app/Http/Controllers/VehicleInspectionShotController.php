<?php

namespace App\Http\Controllers;

use App\Enums\VehicleShot;
use App\Models\Requisition;
use App\Models\VehicleInspection;
use App\Models\VehicleInspectionShot;
use App\Services\VehicleInspections\SaveVehicleInspection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VehicleInspectionShotController extends Controller
{
    /**
     * Open a photo of the vehicle, taken when it left or came back, for whoever can see the requisition.
     * The route binds the inspection and the photo scoped to the requisition, so another inspection's photo is not found.
     */
    public function show(Requisition $requisition, VehicleInspection $vehicleInspection, VehicleInspectionShot $shot): StreamedResponse
    {
        Gate::authorize('view', $vehicleInspection);

        $disk = Storage::disk(SaveVehicleInspection::PhotoDisk);

        abort_unless($disk->exists($shot->path), 404);

        $extension = pathinfo($shot->path, PATHINFO_EXTENSION);
        $name = "revision-{$requisition->number}-{$shot->moment->value}-{$shot->shot->value}";

        if ($shot->shot === VehicleShot::Damage) {
            $name .= "-{$shot->id}";
        }

        return $disk->response($shot->path, "{$name}.{$extension}");
    }
}
