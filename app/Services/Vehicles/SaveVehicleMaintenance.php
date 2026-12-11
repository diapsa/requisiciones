<?php

namespace App\Services\Vehicles;

use App\Models\VehicleMaintenance;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SaveVehicleMaintenance
{
    /**
     * Private disk where the receipts are kept; they are only served through VehicleMaintenanceReceiptController.
     */
    public const string ReceiptDisk = 'local';

    /**
     * Save a new maintenance or correct a saved one (docs/reglas-de-negocio.md#mantenimientos). A new receipt replaces
     * the previous one; without a new one, the saved receipt stays. The given scheduled services replace the saved ones.
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<int>  $scheduledServiceIds
     */
    public function handle(VehicleMaintenance $maintenance, array $attributes, array $scheduledServiceIds, ?UploadedFile $receipt): VehicleMaintenance
    {
        $disk = Storage::disk(self::ReceiptDisk);
        $previousPath = $maintenance->receipt_path;
        $newPath = $receipt?->store("vehicle-maintenances/{$maintenance->vehicle_id}", self::ReceiptDisk) ?: null;

        try {
            DB::transaction(function () use ($maintenance, $attributes, $scheduledServiceIds, $newPath, $previousPath): void {
                $maintenance->fill([...$attributes, 'receipt_path' => $newPath ?? $previousPath])->save();
                $maintenance->scheduledServices()->sync($scheduledServiceIds);
            });
        } catch (Throwable $exception) {
            if ($newPath !== null) {
                $disk->delete($newPath);
            }

            throw $exception;
        }

        if ($newPath !== null && $previousPath !== null) {
            $disk->delete($previousPath);
        }

        return $maintenance;
    }
}
