<?php

namespace App\Notifications;

use App\Models\User;
use App\Models\VehicleInspection;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VehicleInspectionAssigned extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public VehicleInspection $inspection, public User $assigner) {}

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
        $requisition = $this->inspection->requisition;
        $vehicle = $this->inspection->vehicle;
        $title = "Te toca revisar {$vehicle?->model}";

        return (new MailMessage)
            ->subject($title)
            ->view(['mail.vehicle-inspection-assigned', 'mail.vehicle-inspection-assigned-text'], [
                'title' => $title,
                'name' => $notifiable->name,
                'assigner' => $this->assigner->name,
                'vehicle' => implode(' · ', array_filter([$vehicle?->model, $vehicle?->plate_number])),
                'folio' => $requisition?->number,
                'service' => $requisition?->service_description,
                'startsOn' => $requisition?->starts_on->format('d/m/Y'),
                'url' => route('requisitions.show', $this->inspection->requisition_id),
            ]);
    }
}
