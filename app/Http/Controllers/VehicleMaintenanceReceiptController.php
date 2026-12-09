<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\VehicleMaintenance;
use App\Services\Vehicles\SaveVehicleMaintenance;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VehicleMaintenanceReceiptController extends Controller
{
    /**
     * Open the receipt of a maintenance in the browser. The route binds the maintenance scoped to the vehicle.
     */
    public function show(Vehicle $vehicle, VehicleMaintenance $maintenance): StreamedResponse
    {
        $disk = Storage::disk(SaveVehicleMaintenance::ReceiptDisk);
        $path = $maintenance->receipt_path;

        abort_if($path === null || ! $disk->exists($path), 404);

        $extension = pathinfo($path, PATHINFO_EXTENSION);

        return $disk->response($path, "mantenimiento-{$maintenance->id}.{$extension}");
    }
}
