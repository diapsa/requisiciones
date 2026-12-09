<?php

namespace App\Notifications;

use App\Enums\ServiceStatus;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;

class VehicleServicesDue extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * @param  list<array{id: int, model: string, plate_number: string|null, service_warnings: non-empty-list<array{id: int, name: string, interval_km: int|null, interval_months: int|null, baseline_on: string, baseline_km: int, last_on: string, last_km: int, due_on: string|null, due_km: int|null, remaining_days: int|null, remaining_km: int|null, status: string}>}>  $vehicles
     */
    public function __construct(public array $vehicles) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(User $notifiable): MailMessage
    {
        $isOneVehicle = count($this->vehicles) === 1;
        $title = $isOneVehicle
            ? "Le toca servicio a {$this->vehicles[0]['model']}"
            : 'Les toca servicio a '.count($this->vehicles).' vehículos';

        return (new MailMessage)
            ->subject($title)
            ->view(['mail.vehicle-services-due', 'mail.vehicle-services-due-text'], [
                'title' => $title,
                'name' => $notifiable->name,
                'summary' => $this->summarize(),
                'vehicles' => array_map(fn (array $vehicle): array => [
                    'model' => $vehicle['model'],
                    'plate_number' => $vehicle['plate_number'],
                    'services' => array_map(fn (array $service): array => [
                        'name' => $service['name'],
                        'target' => $this->describeTarget($service),
                        'due' => Str::ucfirst($this->describeDue($service)),
                        'is_overdue' => $service['status'] === ServiceStatus::Overdue->value,
                    ], $vehicle['service_warnings']),
                ], $this->vehicles),
                'action' => $isOneVehicle ? 'Ver sus mantenimientos' : 'Ver los vehículos',
                'url' => $isOneVehicle
                    ? route('vehicles.maintenances.index', $this->vehicles[0]['id'])
                    : route('vehicles.index'),
            ]);
    }

    /**
     * How many services are overdue and how many are close: "Hay 1 servicio vencido y 2 por vencer."
     */
    private function summarize(): string
    {
        $services = collect($this->vehicles)->flatMap(fn (array $vehicle): array => $vehicle['service_warnings']);
        $overdue = $services->where('status', ServiceStatus::Overdue->value)->count();
        $soon = $services->count() - $overdue;

        if ($overdue === 0) {
            return "Hay {$soon} ".($soon === 1 ? 'servicio' : 'servicios').' por vencer.';
        }

        return "Hay {$overdue} ".($overdue === 1 ? 'servicio vencido' : 'servicios vencidos').($soon > 0 ? " y {$soon} por vencer." : '.');
    }

    /**
     * When the service is due: "Le toca el 18/12/2026 o a los 55,000 km", or "Le tocaba…" once it is overdue.
     *
     * @param  array{due_on: string|null, due_km: int|null, status: string, ...}  $service
     */
    private function describeTarget(array $service): string
    {
        $verb = $service['status'] === ServiceStatus::Overdue->value ? 'Le tocaba' : 'Le toca';

        return $verb.' '.implode(' o ', array_filter([
            $service['due_on'] !== null ? 'el '.Date::parse($service['due_on'])->format('d/m/Y') : null,
            $service['due_km'] !== null ? 'a los '.$this->formatKm($service['due_km']) : null,
        ]));
    }

    /**
     * How close the service is, with the same words as describeDue() in service-warnings.tsx.
     *
     * @param  array{remaining_days: int|null, remaining_km: int|null, status: string, ...}  $service
     */
    private function describeDue(array $service): string
    {
        $days = $service['remaining_days'];
        $km = $service['remaining_km'];

        if ($service['status'] === ServiceStatus::Overdue->value) {
            $exceeded = array_filter([
                $km !== null && $km < 0 ? $this->formatKm(-$km) : null,
                $days !== null && $days < 0 ? $this->formatDays(-$days) : null,
            ]);

            return $exceeded === [] ? 'ya le toca' : 'vencido por '.implode(' y ', $exceeded);
        }

        if ($days === 0) {
            return 'toca hoy';
        }

        return 'en '.implode(' o ', array_filter([
            $km !== null ? $this->formatKm($km) : null,
            $days !== null ? $this->formatDays($days) : null,
        ]));
    }

    private function formatKm(int $km): string
    {
        return number_format($km).' km';
    }

    private function formatDays(int $days): string
    {
        return $days === 1 ? '1 día' : "{$days} días";
    }
}
