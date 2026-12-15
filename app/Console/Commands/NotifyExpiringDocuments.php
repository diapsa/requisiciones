<?php

namespace App\Console\Commands;

use App\Enums\VehicleDocument;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\VehicleDocumentsExpiring;
use App\Services\Vehicles\ListExpiringDocuments;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Each insurance and verification is emailed once when it is close to expiring and once when it expires
 * (docs/reglas-de-negocio.md#seguro-y-verificación). Changing the date starts over, because what was already emailed is
 * kept with the date it was about.
 */
#[Signature('vehicles:notify-expiring-documents')]
#[Description('Email whoever looks after the vehicles about the insurance and verification that are close to expiring or expired')]
class NotifyExpiringDocuments extends Command
{
    public function handle(ListExpiringDocuments $listExpiringDocuments): int
    {
        $lastNotices = Vehicle::query()->get(['id', 'insurance_last_notice', 'verification_last_notice'])->keyBy('id');
        $vehicles = [];
        $notices = [];

        foreach ($listExpiringDocuments->handle() as $vehicle) {
            $warnings = [];

            foreach ($vehicle['document_warnings'] as $warning) {
                $column = VehicleDocument::from($warning['document'])->noticeColumn();
                $notice = "{$warning['status']}:{$warning['expires_on']}";

                if ($lastNotices->get($vehicle['id'])?->getAttribute($column) !== $notice) {
                    $warnings[] = $warning;
                    $notices[$vehicle['id']][$column] = $notice;
                }
            }

            if ($warnings !== []) {
                $vehicles[] = [...$vehicle, 'document_warnings' => $warnings];
            }
        }

        if ($vehicles === []) {
            $this->info('No new documents to notify.');

            return self::SUCCESS;
        }

        if (! $this->notify(new VehicleDocumentsExpiring($vehicles))) {
            $this->error('The notice could not be sent to anyone; it will be tried again on the next run.');

            return self::FAILURE;
        }

        foreach ($notices as $id => $columns) {
            Vehicle::query()->whereKey($id)->update($columns);
        }

        $this->info(array_sum(array_map(count(...), $notices)).' documents notified.');

        return self::SUCCESS;
    }

    /**
     * Send it to each person apart, so a failed address does not leave out the rest. False when nobody got it.
     */
    private function notify(VehicleDocumentsExpiring $notification): bool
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
