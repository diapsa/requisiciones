<?php

namespace App\Console\Commands;

use App\Models\ScheduledService;
use App\Models\User;
use App\Notifications\VehicleServicesDue;
use App\Services\Vehicles\ListDueServices;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Each service is emailed once when it is close and once when it is overdue (docs/reglas-de-negocio.md#mantenimientos).
 * Doing the service starts over, because what was already emailed is kept with the last time it was done.
 */
#[Signature('vehicles:notify-due-services')]
#[Description('Email whoever looks after the vehicle maintenances about the services that are close or overdue')]
class NotifyDueServices extends Command
{
    public function handle(ListDueServices $listDueServices): int
    {
        $lastNotices = ScheduledService::query()->pluck('last_notice', 'id');
        $vehicles = [];
        $notices = [];

        foreach ($listDueServices->handle() as $vehicle) {
            $services = [];

            foreach ($vehicle['service_warnings'] as $service) {
                $notice = "{$service['status']}:{$service['last_on']}:{$service['last_km']}";

                if ($lastNotices->get($service['id']) !== $notice) {
                    $services[] = $service;
                    $notices[$service['id']] = $notice;
                }
            }

            if ($services !== []) {
                $vehicles[] = [...$vehicle, 'service_warnings' => $services];
            }
        }

        if ($vehicles === []) {
            $this->info('No new services to notify.');

            return self::SUCCESS;
        }

        if (! $this->notify(new VehicleServicesDue($vehicles))) {
            $this->error('The notice could not be sent to anyone; it will be tried again on the next run.');

            return self::FAILURE;
        }

        foreach ($notices as $id => $notice) {
            ScheduledService::query()->whereKey($id)->update(['last_notice' => $notice]);
        }

        $this->info(count($notices).' services notified.');

        return self::SUCCESS;
    }

    /**
     * Send it to each person apart, so a failed address does not leave out the rest. False when nobody got it.
     */
    private function notify(VehicleServicesDue $notification): bool
    {
        $isSent = false;

        foreach (User::permission('manage vehicle maintenances')->enabled()->whereNotNull('email_verified_at')->get() as $user) {
            try {
                $user->notify($notification);
                $isSent = true;
            } catch (TransportExceptionInterface $exception) {
                report($exception);
            }
        }

        return $isSent;
    }
}
