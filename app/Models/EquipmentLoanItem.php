<?php

namespace App\Models;

use App\Enums\EquipmentCondition;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An article that left with its equipment, and how it came back. It keeps its own copy of the name and the quantity,
 * so the history stays the same when the catalog changes.
 *
 * @property int $id
 * @property int|null $equipment_item_id
 * @property string $name
 * @property int $quantity
 * @property EquipmentCondition $condition_out
 * @property bool|null $was_received Whether whoever took the equipment says they were given it; null until they confirm.
 * @property EquipmentCondition|null $condition_in
 * @property string|null $comment
 */
#[Fillable(['equipment_item_id', 'name', 'quantity', 'condition_out', 'was_received', 'condition_in', 'comment'])]
class EquipmentLoanItem extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'condition_out' => EquipmentCondition::class,
            'was_received' => 'boolean',
            'condition_in' => EquipmentCondition::class,
        ];
    }

    /** @return BelongsTo<EquipmentLoan, $this> */
    public function loan(): BelongsTo
    {
        return $this->belongsTo(EquipmentLoan::class, 'equipment_loan_id');
    }

    /** @return BelongsTo<EquipmentItem, $this> */
    public function equipmentItem(): BelongsTo
    {
        return $this->belongsTo(EquipmentItem::class);
    }
}
