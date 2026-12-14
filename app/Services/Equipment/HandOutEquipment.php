<?php

namespace App\Services\Equipment;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentEventType;
use App\Models\Equipment;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HandOutEquipment
{
    public function __construct(private CheckEquipment $checkEquipment) {}

    /**
     * Register that an equipment leaves with the given articles, once the requisition is authorized
     * (docs/reglas-de-negocio.md#equipos). An equipment is only out on one trip at a time.
     *
     * Whoever hands it out checks how everything is, so the catalog is corrected first. An equipment that turns out to
     * be in poor condition or missing stays: returns false, with the catalog corrected.
     *
     * @param  array<int, array{condition: EquipmentCondition, comment: string|null}>  $items  By the id of the article.
     * @param  list<int>  $takenItemIds
     */
    public function handle(EquipmentLoan $loan, User $user, EquipmentCondition $condition, ?string $notes, array $items, array $takenItemIds): bool
    {
        return DB::transaction(function () use ($loan, $user, $condition, $notes, $items, $takenItemIds): bool {
            $requisition = $loan->requisition()->firstOrFail()->lockForOpenMutation();
            $equipment = Equipment::query()->lockForUpdate()->findOrFail($loan->equipment_id);
            $loan = EquipmentLoan::query()->lockForUpdate()->findOrFail($loan->id);

            $problem = match (true) {
                ! $requisition->acceptsDeposits() => 'La requisición debe estar autorizada para entregar el equipo.',
                $loan->handed_out_at !== null => 'Este equipo ya se entregó.',
                $equipment->openLoan !== null => 'Este equipo todavía no regresa de otro viaje.',
                ! $equipment->isUsable() => 'Este equipo no está disponible.',
                default => null,
            };

            if ($problem !== null) {
                throw ValidationException::withMessages(['equipment' => $problem]);
            }

            $this->checkEquipment->handle($equipment, $user, EquipmentEventType::HandedOut, $condition, $notes, $items, $loan);

            if (! $condition->isUsable()) {
                return false;
            }

            $loan->update(['handed_out_by' => $user->id, 'handed_out_at' => now(), 'departure_condition' => $condition]);

            $loan->items()->createMany($equipment->items()->whereKey($takenItemIds)->orderBy('id')->get()
                ->map(fn (EquipmentItem $item): array => [
                    'equipment_item_id' => $item->id,
                    'name' => $item->name,
                    'serial_number' => $item->serial_number,
                    'condition_out' => $item->condition,
                ]));

            return true;
        });
    }
}
