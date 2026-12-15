<?php

namespace App\Models;

use App\Enums\ServiceStatus;
use App\Enums\VehicleCheckPoint;
use App\Enums\VehicleDocument;
use App\Enums\VehicleItemStatus;
use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;

/**
 * The decimal:2 casts always give numeric strings, such as "15.00".
 *
 * @property numeric-string $tank_capacity_liters
 * @property numeric-string $km_per_liter
 * @property Carbon|null $insurance_expires_on
 * @property Carbon|null $verification_expires_on
 */
#[Fillable(['model', 'plate_number', 'tank_capacity_liters', 'km_per_liter', 'is_active', 'insurance_expires_on', 'verification_expires_on'])]
class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use HasFactory;

    /**
     * The relations currentKm() and serviceSchedule() read; load them when listing several vehicles.
     */
    public const array ServiceRelations = ['latestInspection', 'latestMaintenance', 'scheduledServices.maintenances'];

    /**
     * How many days before the insurance or the verification expires the warnings start.
     */
    public const int DocumentWarningDays = 15;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tank_capacity_liters' => 'decimal:2',
            'km_per_liter' => 'decimal:2',
            'is_active' => 'boolean',
            'insurance_expires_on' => 'date',
            'verification_expires_on' => 'date',
        ];
    }

    /**
     * The trips that take it, whether or not they ask for fuel.
     *
     * @return HasMany<Requisition, $this>
     */
    public function requisitions(): HasMany
    {
        return $this->hasMany(Requisition::class);
    }

    /** @return HasMany<RequisitionItem, $this> */
    public function requisitionItems(): HasMany
    {
        return $this->hasMany(RequisitionItem::class);
    }

    /** @return HasMany<VehicleInspection, $this> */
    public function inspections(): HasMany
    {
        return $this->hasMany(VehicleInspection::class);
    }

    /** @return HasMany<VehicleItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(VehicleItem::class);
    }

    /** @return HasMany<VehicleItemEvent, $this> */
    public function itemEvents(): HasMany
    {
        return $this->hasMany(VehicleItemEvent::class);
    }

    /**
     * What every new vehicle starts with; afterwards each one has its own list.
     */
    public function addFirstItems(): void
    {
        $this->items()->createMany(array_map(
            fn (VehicleCheckPoint $point): array => ['name' => $point->label(), 'status' => VehicleItemStatus::Good],
            VehicleCheckPoint::inventory(),
        ));
    }

    /** @return HasMany<VehicleMaintenance, $this> */
    public function maintenances(): HasMany
    {
        return $this->hasMany(VehicleMaintenance::class);
    }

    /** @return HasOne<VehicleInspection, $this> */
    public function latestInspection(): HasOne
    {
        return $this->hasOne(VehicleInspection::class)->ofMany(
            ['inspected_at' => 'max', 'id' => 'max'],
            fn (Builder $inspections) => $inspections->whereNotNull('departure_km'),
        );
    }

    /** @return HasOne<VehicleMaintenance, $this> */
    public function latestMaintenance(): HasOne
    {
        return $this->hasOne(VehicleMaintenance::class)->ofMany(['performed_on' => 'max', 'id' => 'max']);
    }

    /** @return HasMany<ScheduledService, $this> */
    public function scheduledServices(): HasMany
    {
        return $this->hasMany(ScheduledService::class);
    }

    /**
     * What the odometer reads as far as anyone knows: the highest of the last trip, the last maintenance and the
     * mileages the scheduled services started from.
     */
    public function currentKm(): ?int
    {
        return max(
            $this->latestInspection?->lastKm(),
            $this->latestMaintenance?->odometer_km,
            $this->scheduledServices->max('baseline_km'),
        );
    }

    /**
     * What identifies the vehicle on every page about it, and how many things each of those pages warns about.
     *
     * @return array{id: int, model: string, plate_number: string|null, is_active: bool, current_km: int|null, service_warnings_count: int, items_to_replace_count: int}
     */
    public function header(): array
    {
        return [
            'id' => $this->id,
            'model' => $this->model,
            'plate_number' => $this->plate_number,
            'is_active' => $this->is_active,
            'current_km' => $this->currentKm(),
            'service_warnings_count' => $this->is_active ? count($this->serviceWarnings()) : 0,
            'items_to_replace_count' => $this->items()->whereIn('status', VehicleItemStatus::unusable())->count(),
        ];
    }

    /**
     * Every scheduled service with when it is due, the most urgent first.
     *
     * @return list<array{id: int, name: string, interval_km: int|null, interval_months: int|null, baseline_on: string, baseline_km: int, last_on: string, last_km: int, due_on: string|null, due_km: int|null, remaining_days: int|null, remaining_km: int|null, status: string}>
     */
    public function serviceSchedule(): array
    {
        $currentKm = $this->currentKm() ?? 0;
        $urgency = [ServiceStatus::Overdue->value => 0, ServiceStatus::Soon->value => 1, ServiceStatus::OnTime->value => 2];

        return array_values($this->scheduledServices
            ->map(fn (ScheduledService $service): array => $service->schedule($currentKm))
            ->sortBy(fn (array $service): array => [$urgency[$service['status']], $service['name']])
            ->all());
    }

    /**
     * The scheduled services that are close or overdue. They only warn; the vehicle can still be used.
     *
     * @return list<array{id: int, name: string, interval_km: int|null, interval_months: int|null, baseline_on: string, baseline_km: int, last_on: string, last_km: int, due_on: string|null, due_km: int|null, remaining_days: int|null, remaining_km: int|null, status: string}>
     */
    public function serviceWarnings(): array
    {
        return array_values(array_filter(
            $this->serviceSchedule(),
            fn (array $service): bool => $service['status'] !== ServiceStatus::OnTime->value,
        ));
    }

    /**
     * The insurance and verification that expire within 15 days or already expired. They only warn; the vehicle can still be used.
     *
     * @return list<array{document: string, name: string, expires_on: string, remaining_days: int, status: string}>
     */
    public function documentWarnings(): array
    {
        $warnings = [];

        foreach (VehicleDocument::cases() as $document) {
            $expiresOn = match ($document) {
                VehicleDocument::Insurance => $this->insurance_expires_on,
                VehicleDocument::Verification => $this->verification_expires_on,
            };

            if ($expiresOn === null) {
                continue;
            }

            $remainingDays = (int) Date::today()->diffInDays($expiresOn, false);

            if ($remainingDays > self::DocumentWarningDays) {
                continue;
            }

            $warnings[] = [
                'document' => $document->value,
                'name' => $document->label(),
                'expires_on' => $expiresOn->toDateString(),
                'remaining_days' => $remainingDays,
                'status' => $remainingDays < 0 ? ServiceStatus::Overdue->value : ServiceStatus::Soon->value,
            ];
        }

        return $warnings;
    }
}
