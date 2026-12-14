<?php

namespace App\Notifications;

use App\Enums\ServiceStatus;
use App\Enums\VehicleDocument;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;

class VehicleDocumentsExpiring extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * @param  list<array{id: int, model: string, plate_number: string|null, document_warnings: non-empty-list<array{document: string, name: string, expires_on: string, remaining_days: int, status: string}>}>  $vehicles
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
        $title = count($this->vehicles) === 1
            ? 'Renueva '.$this->nameDocuments($this->vehicles[0]['document_warnings']).' de '.$this->vehicles[0]['model']
            : 'Renueva los documentos de '.count($this->vehicles).' vehículos';

        return (new MailMessage)
            ->subject($title)
            ->view(['mail.vehicle-documents-expiring', 'mail.vehicle-documents-expiring-text'], [
                'title' => $title,
                'name' => $notifiable->name,
                'summary' => $this->summarize(),
                'vehicles' => array_map(fn (array $vehicle): array => [
                    'model' => $vehicle['model'],
                    'plate_number' => $vehicle['plate_number'],
                    'documents' => array_map(fn (array $warning): array => [
                        'name' => $warning['name'],
                        'target' => $this->describeTarget($warning),
                        'due' => $this->describeDue($warning),
                        'is_overdue' => $warning['status'] === ServiceStatus::Overdue->value,
                    ], $vehicle['document_warnings']),
                ], $this->vehicles),
                'action' => 'Ver los vehículos',
                'url' => route('vehicles.index'),
            ]);
    }

    /**
     * "el seguro", "la verificación" or "el seguro y la verificación".
     *
     * @param  non-empty-list<array{document: string, name: string, ...}>  $warnings
     */
    private function nameDocuments(array $warnings): string
    {
        return implode(' y ', array_map(
            fn (array $warning): string => ($warning['document'] === VehicleDocument::Insurance->value ? 'el ' : 'la ').Str::lower($warning['name']),
            $warnings,
        ));
    }

    /**
     * How many documents expired and how many are close: "Hay 1 documento vencido y 2 por vencer."
     */
    private function summarize(): string
    {
        $warnings = collect($this->vehicles)->flatMap(fn (array $vehicle): array => $vehicle['document_warnings']);
        $overdue = $warnings->where('status', ServiceStatus::Overdue->value)->count();
        $soon = $warnings->count() - $overdue;

        if ($overdue === 0) {
            return "Hay {$soon} ".($soon === 1 ? 'documento' : 'documentos').' por vencer.';
        }

        return "Hay {$overdue} ".($overdue === 1 ? 'documento vencido' : 'documentos vencidos').($soon > 0 ? " y {$soon} por vencer." : '.');
    }

    /**
     * The date: "Vence el 17/12/2026", or "Venció el 10/12/2026" once it expired.
     *
     * @param  array{expires_on: string, status: string, ...}  $warning
     */
    private function describeTarget(array $warning): string
    {
        $verb = $warning['status'] === ServiceStatus::Overdue->value ? 'Venció' : 'Vence';

        return $verb.' el '.Date::parse($warning['expires_on'])->format('d/m/Y');
    }

    /**
     * How close it is: "Vence en 3 días", "Vence hoy" or "Vencido hace 4 días".
     *
     * @param  array{remaining_days: int, status: string, ...}  $warning
     */
    private function describeDue(array $warning): string
    {
        $days = $warning['remaining_days'];

        if ($warning['status'] === ServiceStatus::Overdue->value) {
            return 'Vencido hace '.$this->formatDays(-$days);
        }

        return $days === 0 ? 'Vence hoy' : 'Vence en '.$this->formatDays($days);
    }

    private function formatDays(int $days): string
    {
        return $days === 1 ? '1 día' : "{$days} días";
    }
}
