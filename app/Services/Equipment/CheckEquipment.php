<?php

namespace App\Services\Equipment;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentEventType;
use App\Models\Equipment;
use App\Models\EquipmentLoan;
use App\Models\User;

/**
 * Someone looked at an equipment and all of its articles, when handing it out or reviewing the inventory
 * (docs/reglas-de-negocio.md#equipos).
 */
class CheckEquipment
{
    public function __construct(private TrackEquipment $trackEquipment) {}

    /**
     * Leave the catalog as it was found. Call it inside a transaction.
     *
     * @param  array<int, array{condition: EquipmentCondition, comment: string|null}>  $items  By the id of the article.
     */
    public function handle(Equipment $equipment, User $user, EquipmentEventType $type, EquipmentCondition $condition, ?string $notes, array $items, ?EquipmentLoan $loan = null): void
    {
        $equipment->fill(['condition' => $condition, 'reviewed_at' => now()]);
        $this->trackEquipment->save($equipment, $user, $type, $notes, $loan);

        foreach ($equipment->items()->whereKey(array_keys($items))->get() as $item) {
            $item->fill(['condition' => $items[$item->id]['condition']]);
            $this->trackEquipment->save($item, $user, $type, $items[$item->id]['comment'], $loan);
        }
    }
}
