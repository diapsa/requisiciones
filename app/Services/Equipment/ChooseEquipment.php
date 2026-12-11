<?php

namespace App\Services\Equipment;

use App\Models\Equipment;
use App\Models\Requisition;
use App\Services\Requisitions\ListBookings;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChooseEquipment
{
    public function __construct(private ListBookings $listBookings) {}

    /**
     * Leave the requisition asking for exactly the given equipment. What already left stays, whether it is in the list
     * or not. What another trip has occupied on the same days cannot be added (docs/reglas-de-negocio.md#equipos).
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

            // Locked before reading the bookings, so two trips cannot both get the same equipment.
            $chosen = Equipment::query()->whereKey($equipmentIds)->orderBy('id')->lockForUpdate()->get();
            $bookings = $this->listBookings->ofEquipment($requisition);

            $requisition->equipmentLoans()->whereNull('handed_out_at')->whereNotIn('equipment_id', $equipmentIds)->delete();

            foreach ($chosen->except($requisition->equipmentLoans()->pluck('equipment_id')->all()) as $equipment) {
                if (! $equipment->isUsable()) {
                    throw ValidationException::withMessages(['equipment' => "{$equipment->name} no está disponible."]);
                }

                if ($this->listBookings->blocking($bookings[$equipment->id] ?? [], $requisition) !== null) {
                    throw ValidationException::withMessages(['equipment' => "{$equipment->name} ya está ocupado en esas fechas."]);
                }

                $requisition->equipmentLoans()->create(['equipment_id' => $equipment->id]);
            }
        });
    }
}
