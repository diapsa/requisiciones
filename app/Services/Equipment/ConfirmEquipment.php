<?php

namespace App\Services\Equipment;

use App\Enums\EquipmentEventType;
use App\Enums\EquipmentLoanStatus;
use App\Models\EquipmentLoan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConfirmEquipment
{
    public function __construct(private TrackEquipment $trackEquipment) {}

    /**
     * Whoever took an equipment confirms which of its articles they were given (docs/reglas-de-negocio.md#equipos).
     * What they say they were not given stays in the history of the article.
     *
     * @param  array<int, bool>  $received  By the id of the loan item.
     */
    public function handle(EquipmentLoan $loan, User $user, array $received, ?string $notes): void
    {
        DB::transaction(function () use ($loan, $user, $received, $notes): void {
            $loan = EquipmentLoan::query()->lockForUpdate()->findOrFail($loan->id);

            if ($loan->status() !== EquipmentLoanStatus::Out || $loan->confirmed_at !== null) {
                throw ValidationException::withMessages(['equipment' => 'Este equipo ya no se puede confirmar.']);
            }

            $loan->update(['confirmed_at' => now(), 'confirmation_notes' => $notes]);

            foreach ($loan->items()->with('equipmentItem')->get() as $item) {
                $item->update(['was_received' => $received[$item->id]]);

                if (! $received[$item->id] && $item->equipmentItem !== null) {
                    $this->trackEquipment->record($item->equipmentItem, $user, EquipmentEventType::NotReceived, $notes, $loan);
                }
            }
        });
    }
}
