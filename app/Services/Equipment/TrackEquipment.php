<?php

namespace App\Services\Equipment;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentEventType;
use App\Enums\EquipmentPlace;
use App\Models\BusinessUnit;
use App\Models\Equipment;
use App\Models\EquipmentEvent;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the history of the equipment and its articles (docs/reglas-de-negocio.md#equipos).
 */
class TrackEquipment
{
    /** What goes in the history when it changes, as the interface calls it. */
    private const array FieldLabels = [
        'name' => 'Nombre',
        'description' => 'Descripción',
        'quantity' => 'Cantidad',
        'condition' => 'Condición',
        'is_active' => 'Activo',
        'business_unit_id' => 'Ciudad',
        'place' => 'Lugar',
        'case_business_unit_id' => 'Maletín en',
        'serial_number' => 'Número de serie',
        'brand' => 'Marca',
        'model' => 'Modelo',
        'purchased_on' => 'Fecha de compra',
        'supplier' => 'Proveedor',
        'calibration_path' => 'Calibración',
        'comments' => 'Comentarios',
    ];

    /**
     * Save the changes made to an equipment or article and leave them in its history. Without changes, nothing is added.
     */
    public function save(Equipment|EquipmentItem $record, User $user, EquipmentEventType $type, ?string $reason = null, ?EquipmentLoan $loan = null): void
    {
        $isNew = ! $record->exists;
        $changes = $isNew ? [] : $this->changes($record);
        $condition = $record->isDirty('condition') ? $record->condition : null;

        DB::transaction(function () use ($record, $user, $type, $reason, $loan, $isNew, $changes, $condition): void {
            $record->save();

            if ($isNew || $changes !== []) {
                $this->record($record, $user, $type, $reason, $loan, $changes, $condition);
            }
        });
    }

    /**
     * Add something that happened to the history.
     *
     * @param  list<array{field: string, from: string|null, to: string|null}>  $changes
     */
    public function record(
        Equipment|EquipmentItem $record,
        User $user,
        EquipmentEventType $type,
        ?string $reason = null,
        ?EquipmentLoan $loan = null,
        array $changes = [],
        ?EquipmentCondition $condition = null,
    ): void {
        $isItem = $record instanceof EquipmentItem;

        EquipmentEvent::query()->create([
            'equipment_id' => $isItem ? $record->equipment_id : $record->id,
            'equipment_item_id' => $isItem ? $record->id : null,
            'item_name' => $isItem ? $record->name : null,
            'equipment_loan_id' => $loan?->id,
            'user_id' => $user->id,
            'type' => $type,
            'changes' => $changes,
            'condition' => $condition,
            'reason' => $reason,
        ]);
    }

    /**
     * What is about to change.
     *
     * @return list<array{field: string, from: string|null, to: string|null}>
     */
    private function changes(Equipment|EquipmentItem $record): array
    {
        $changes = [];

        foreach (self::FieldLabels as $field => $label) {
            if (array_key_exists($field, $record->getAttributes()) && $record->isDirty($field)) {
                $changes[] = [
                    'field' => $label,
                    'from' => $this->describe($field, $record->getOriginal($field)),
                    'to' => $this->describe($field, $record->getAttribute($field)),
                ];
            }
        }

        return $changes;
    }

    /**
     * A value as a person reads it. The history keeps it like this, so it stays the same when the catalogs change.
     */
    private function describe(string $field, mixed $value): ?string
    {
        return match (true) {
            $value === null => null,
            $value instanceof EquipmentCondition, $value instanceof EquipmentPlace => $value->label(),
            $value instanceof CarbonInterface => $value->format('d/m/Y'),
            is_bool($value) => $value ? 'Sí' : 'No',
            $field === 'calibration_path' => 'Archivo',
            in_array($field, ['business_unit_id', 'case_business_unit_id'], true) => BusinessUnit::query()->whereKey($value)->first()?->name,
            is_scalar($value) => (string) $value,
            default => null,
        };
    }
}
