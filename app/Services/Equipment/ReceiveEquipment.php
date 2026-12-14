<?php

namespace App\Services\Equipment;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentEventType;
use App\Enums\EquipmentLoanStatus;
use App\Models\EquipmentLoan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReceiveEquipment
{
    public function __construct(private TrackEquipment $trackEquipment) {}

    /**
     * Register that an equipment came back and how it and its articles are, which also updates the catalog. It does not
     * depend on the requisition: an equipment may come back after it was closed (docs/reglas-de-negocio.md#equipos).
     *
     * @param  array<int, array{condition: EquipmentCondition, comment: string|null}>  $items  By the id of the loan item.
     */
    public function handle(EquipmentLoan $loan, User $user, EquipmentCondition $condition, ?string $notes, array $items): void
    {
        DB::transaction(function () use ($loan, $user, $condition, $notes, $items): void {
            $loan = EquipmentLoan::query()->lockForUpdate()->findOrFail($loan->id);

            if ($loan->status() !== EquipmentLoanStatus::Out) {
                throw ValidationException::withMessages(['equipment' => 'Este equipo no está en campo.']);
            }

            $loan->update([
                'received_by' => $user->id,
                'returned_at' => now(),
                'return_condition' => $condition,
                'return_notes' => $notes,
            ]);
            $equipment = $loan->equipment()->firstOrFail()->fill(['condition' => $condition]);
            $this->trackEquipment->save($equipment, $user, EquipmentEventType::Returned, $notes, $loan);

            foreach ($loan->items()->with('equipmentItem')->get() as $item) {
                $item->update([
                    'condition_in' => $items[$item->id]['condition'],
                    'comment' => $items[$item->id]['comment'],
                ]);

                if ($item->equipmentItem !== null) {
                    $item->equipmentItem->fill(['condition' => $items[$item->id]['condition']]);
                    $this->trackEquipment->save($item->equipmentItem, $user, EquipmentEventType::Returned, $items[$item->id]['comment'], $loan);
                }
            }
        });
    }
}
