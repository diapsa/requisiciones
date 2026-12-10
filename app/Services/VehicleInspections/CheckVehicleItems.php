<?php

namespace App\Services\VehicleInspections;

use App\Enums\EquipmentCondition;
use App\Enums\VehicleItemEventType;
use App\Models\User;
use App\Models\VehicleInspection;
use App\Models\VehicleItemCheck;
use App\Services\Vehicles\TrackVehicleItem;

/**
 * Someone looked at what the vehicle carries, before a trip or when it came back
 * (docs/reglas-de-negocio.md#inventario-del-vehículo). Call it inside a transaction.
 */
class CheckVehicleItems
{
    public function __construct(private TrackVehicleItem $trackVehicleItem) {}

    /**
     * Before the trip. Once the vehicle is back, correcting it no longer changes the inventory: the return says how
     * things are now.
     *
     * @param  array<int, array{condition: EquipmentCondition, comment: string|null}>  $answers  By the id of the vehicle item.
     */
    public function departure(VehicleInspection $inspection, User $user, array $answers): void
    {
        foreach ($inspection->itemsToCheck() as $check) {
            $answer = $answers[$check->vehicle_item_id];
            $check->fill(['departure_condition' => $answer['condition'], 'departure_comment' => $answer['comment']]);
            $isNews = $check->isDirty('departure_condition') && $inspection->arrived_at === null;
            $check->save();

            if ($isNews) {
                $this->updateInventory($check, $user, VehicleItemEventType::Departure, $answer, $inspection);
            }
        }

        $inspection->load('itemChecks');
    }

    /**
     * When it comes back.
     *
     * @param  array<int, array{condition: EquipmentCondition, comment: string|null}>  $answers  By the id of the vehicle item.
     */
    public function arrival(VehicleInspection $inspection, User $user, array $answers): void
    {
        foreach ($inspection->itemsToReturn() as $check) {
            $answer = $answers[$check->vehicle_item_id];
            $check->fill(['arrival_condition' => $answer['condition'], 'arrival_comment' => $answer['comment']]);
            $isNews = $check->isDirty('arrival_condition');
            $check->save();

            if ($isNews) {
                $this->updateInventory($check, $user, VehicleItemEventType::Arrival, $answer, $inspection);
            }
        }
    }

    /**
     * Only with what someone has just found: saving the same answer again must not undo what was replaced since then.
     *
     * @param  array{condition: EquipmentCondition, comment: string|null}  $answer
     */
    private function updateInventory(VehicleItemCheck $check, User $user, VehicleItemEventType $type, array $answer, VehicleInspection $inspection): void
    {
        $item = $check->vehicleItem()->firstOrFail();

        if (! $item->trashed()) {
            $item->fill(['condition' => $answer['condition']]);
            $this->trackVehicleItem->save($item, $user, $type, $answer['comment'], $inspection);
        }
    }
}
