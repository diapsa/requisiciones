<?php

namespace App\Services\Equipment;

use App\Models\Equipment;
use App\Models\Requisition;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChooseEquipment
{
    /**
     * Leave the requisition asking for exactly the given equipment. What already left stays, whether it is in the list
     * or not (docs/reglas-de-negocio.md#equipos).
     *
     * @param  list<int>  $equipmentIds
     */
    public function handle(Requisition $requisition, array $equipmentIds): void
    {
        DB::transaction(function () use ($requisition, $equipmentIds): void {
            $requisition = $requisition->lockForOpenMutation();

            if (! $requisition->acceptsEquipment()) {
                throw ValidationException::withMessages(['equipment' => 'Los equipos ya no se pueden cambiar en esta requisición.']);
            }

            $requisition->equipmentLoans()->whereNull('handed_out_at')->whereNotIn('equipment_id', $equipmentIds)->delete();

            $newEquipment = Equipment::query()
                ->whereKey($equipmentIds)
                ->whereNotIn('id', $requisition->equipmentLoans()->select('equipment_id'))
                ->get();

            foreach ($newEquipment as $equipment) {
                if (! $equipment->isUsable()) {
                    throw ValidationException::withMessages(['equipment' => "{$equipment->name} no está disponible."]);
                }

                $requisition->equipmentLoans()->create(['equipment_id' => $equipment->id]);
            }
        });
    }
}
