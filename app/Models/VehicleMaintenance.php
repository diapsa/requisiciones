<?php

namespace App\Models;

use App\Enums\MaintenanceType;
use Carbon\CarbonImmutable;
use Database\Factories\VehicleMaintenanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * One visit of a vehicle to the workshop (docs/reglas-de-negocio.md#mantenimientos).
 *
 * @property int $vehicle_id
 * @property int $registered_by
 * @property MaintenanceType $type
 * @property CarbonImmutable $performed_on
 * @property int $odometer_km
 * @property string $description
 * @property string|null $workshop
 * @property numeric-string|null $cost
 * @property string|null $receipt_path
 */
#[Fillable(['vehicle_id', 'registered_by', 'type', 'performed_on', 'odometer_km', 'description', 'workshop', 'cost', 'receipt_path'])]
class VehicleMaintenance extends Model
{
    /** @use HasFactory<VehicleMaintenanceFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => MaintenanceType::class,
            'performed_on' => 'date',
            'odometer_km' => 'integer',
            'cost' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return BelongsTo<User, $this> */
    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    /**
     * The scheduled services that were done in this maintenance; their count starts again from it.
     *
     * @return BelongsToMany<ScheduledService, $this>
     */
    public function scheduledServices(): BelongsToMany
    {
        return $this->belongsToMany(ScheduledService::class, 'maintenance_services');
    }
}
