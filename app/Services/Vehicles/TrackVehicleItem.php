<?php

namespace App\Services\Vehicles;

use App\Enums\EquipmentCondition;
use App\Enums\VehicleItemEventType;
use App\Models\User;
use App\Models\VehicleInspection;
use App\Models\VehicleItem;
use App\Models\VehicleItemEvent;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the history of what each vehicle carries (docs/reglas-de-negocio.md#inventario-del-vehículo).
 */
class TrackVehicleItem
{
    /** What goes in the history when it changes, as the interface calls it. */
    private const array FieldLabels = [
        'name' => 'Nombre',
        'quantity' => 'Cantidad',
        'condition' => 'Condición',
        'serial_number' => 'Número de serie',
        'comments' => 'Comentarios',
    ];

    /**
     * Save the changes made to an article and leave them in its history. Without changes, nothing is added.
     */
    public function save(VehicleItem $item, User $user, VehicleItemEventType $type, ?string $reason = null, ?VehicleInspection $inspection = null): void
    {
        $isNew = ! $item->exists;
        $changes = $isNew ? [] : $this->changes($item);

        DB::transaction(function () use ($item, $user, $type, $reason, $inspection, $isNew, $changes): void {
            $item->save();

            if ($isNew || $changes !== []) {
                $this->record($item, $user, $type, $reason, $inspection, $changes);
            }
        });
    }

    /**
     * Add something that happened to the history.
     *
     * @param  list<array{field: string, from: string|null, to: string|null}>  $changes
     */
    public function record(VehicleItem $item, User $user, VehicleItemEventType $type, ?string $reason = null, ?VehicleInspection $inspection = null, array $changes = []): void
    {
        VehicleItemEvent::query()->create([
            'vehicle_id' => $item->vehicle_id,
            'vehicle_item_id' => $item->id,
            'item_name' => $item->name,
            'vehicle_inspection_id' => $inspection?->id,
            'user_id' => $user->id,
            'type' => $type,
            'changes' => $changes,
            'reason' => $reason,
        ]);
    }

    /**
     * What is about to change, as a person reads it.
     *
     * @return list<array{field: string, from: string|null, to: string|null}>
     */
    private function changes(VehicleItem $item): array
    {
        $changes = [];

        foreach (self::FieldLabels as $field => $label) {
            if ($item->isDirty($field)) {
                $changes[] = [
                    'field' => $label,
                    'from' => $this->describe($item->getOriginal($field)),
                    'to' => $this->describe($item->getAttribute($field)),
                ];
            }
        }

        return $changes;
    }

    private function describe(mixed $value): ?string
    {
        return match (true) {
            $value instanceof EquipmentCondition => $value->label(),
            is_scalar($value) => (string) $value,
            default => null,
        };
    }
}
