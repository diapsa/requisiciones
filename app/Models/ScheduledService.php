<?php

namespace App\Models;

use App\Enums\ServiceStatus;
use Carbon\CarbonImmutable;
use Database\Factories\ScheduledServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A service a vehicle needs every so many kilometers or months, such as the oil change
 * (docs/reglas-de-negocio.md#mantenimientos). The baseline is when it was last done before keeping the history here.
 *
 * @property int $vehicle_id
 * @property string $name
 * @property int|null $interval_km
 * @property int|null $interval_months
 * @property CarbonImmutable $baseline_on
 * @property int $baseline_km
 * @property string|null $last_notice the status and the last time it was done of the last email about it
 */
#[Fillable(['vehicle_id', 'name', 'interval_km', 'interval_months', 'baseline_on', 'baseline_km'])]
class ScheduledService extends Model
{
    /** @use HasFactory<ScheduledServiceFactory> */
    use HasFactory;

    /** How long before a service is due it starts to warn. */
    private const int WarningDays = 15;

    private const int WarningKm = 500;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'interval_km' => 'integer',
            'interval_months' => 'integer',
            'baseline_on' => 'date',
            'baseline_km' => 'integer',
        ];
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * The maintenances in which this service was done.
     *
     * @return BelongsToMany<VehicleMaintenance, $this>
     */
    public function maintenances(): BelongsToMany
    {
        return $this->belongsToMany(VehicleMaintenance::class, 'maintenance_services');
    }

    /**
     * When it was last done and when it is due again, by date or by mileage, whichever comes first.
     *
     * @return array{id: int, name: string, interval_km: int|null, interval_months: int|null, baseline_on: string, baseline_km: int, last_on: string, last_km: int, due_on: string|null, due_km: int|null, remaining_days: int|null, remaining_km: int|null, status: string}
     */
    public function schedule(int $currentKm): array
    {
        [$lastOn, $lastKm] = $this->lastDone();

        $dueOn = $this->interval_months === null ? null : $lastOn->addMonthsNoOverflow($this->interval_months);
        $dueKm = $this->interval_km === null ? null : $lastKm + $this->interval_km;
        $remainingDays = $dueOn === null ? null : (int) today()->diffInDays($dueOn);
        $remainingKm = $dueKm === null ? null : $dueKm - $currentKm;

        $status = match (true) {
            $remainingDays !== null && $remainingDays < 0, $remainingKm !== null && $remainingKm <= 0 => ServiceStatus::Overdue,
            $remainingDays !== null && $remainingDays <= self::WarningDays, $remainingKm !== null && $remainingKm <= self::WarningKm => ServiceStatus::Soon,
            default => ServiceStatus::OnTime,
        };

        return [
            'id' => $this->id,
            'name' => $this->name,
            'interval_km' => $this->interval_km,
            'interval_months' => $this->interval_months,
            'baseline_on' => $this->baseline_on->toDateString(),
            'baseline_km' => $this->baseline_km,
            'last_on' => $lastOn->toDateString(),
            'last_km' => $lastKm,
            'due_on' => $dueOn?->toDateString(),
            'due_km' => $dueKm,
            'remaining_days' => $remainingDays,
            'remaining_km' => $remainingKm,
            'status' => $status->value,
        ];
    }

    /**
     * The date and the mileage of the last maintenance that included it, or the baseline if it is more recent.
     *
     * @return array{CarbonImmutable, int}
     */
    private function lastDone(): array
    {
        $maintenance = $this->maintenances->sortBy([['performed_on', 'desc'], ['id', 'desc']])->first();

        return $maintenance === null || $maintenance->performed_on->lt($this->baseline_on)
            ? [$this->baseline_on, $this->baseline_km]
            : [$maintenance->performed_on, $maintenance->odometer_km];
    }
}
