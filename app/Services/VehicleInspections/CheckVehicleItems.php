<?php

namespace App\Services\VehicleInspections;

use App\Enums\VehicleItemEventType;
use App\Enums\VehicleItemStatus;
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
     * @param  array<int, array{status: VehicleItemStatus, comment: string|null}>  $answers  By the id of the vehicle item.
     */
    public function departure(VehicleInspection $inspection, User $user, array $answers): void
    {
        foreach ($inspection->itemsToCheck() as $check) {
            $answer = $answers[$check->vehicle_item_id];
            $check->fill(['departure_status' => $answer['status'], 'departure_comment' => $answer['comment']]);
            $isNews = $check->isDirty('departure_status') && $inspection->arrived_at === null;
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
     * @param  array<int, array{status: VehicleItemStatus, comment: string|null}>  $answers  By the id of the vehicle item.
     */
    public function arrival(VehicleInspection $inspection, User $user, array $answers): void
    {
        foreach ($inspection->itemsToReturn() as $check) {
            $answer = $answers[$check->vehicle_item_id];
            $check->fill(['arrival_status' => $answer['status'], 'arrival_comment' => $answer['comment']]);
            $isNews = $check->isDirty('arrival_status');
            $check->save();

            if ($isNews) {
                $this->updateInventory($check, $user, VehicleItemEventType::Arrival, $answer, $inspection);
            }
        }
    }

    /**
     * Only with what someone has just found: saving the same answer again must not undo what was replaced since then.
     *
     * @param  array{status: VehicleItemStatus, comment: string|null}  $answer
     */
    private function updateInventory(VehicleItemCheck $check, User $user, VehicleItemEventType $type, array $answer, VehicleInspection $inspection): void
    {
        $item = $check->vehicleItem()->firstOrFail();

        if (! $item->trashed()) {
            $item->fill(['status' => $answer['status']]);
            $this->trackVehicleItem->save($item, $user, $type, $answer['comment'], $inspection);
        }
    }
}
