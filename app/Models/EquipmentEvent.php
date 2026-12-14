<?php

namespace App\Models;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentEventType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Something that happened to an equipment or to one of its articles: who did it, when, what changed and why
 * (docs/reglas-de-negocio.md#equipos). It is never edited or deleted.
 *
 * @property int $id
 * @property int $equipment_id
 * @property int|null $equipment_item_id Null when it is about the equipment itself.
 * @property string|null $item_name
 * @property int|null $equipment_loan_id The trip it happened on.
 * @property EquipmentEventType $type
 * @property list<array{field: string, from: string|null, to: string|null}> $changes In the words of that moment.
 * @property EquipmentCondition|null $condition The condition it was left in, when it changed.
 * @property string|null $reason
 * @property CarbonImmutable $created_at
 */
#[Fillable(['equipment_id', 'equipment_item_id', 'item_name', 'equipment_loan_id', 'user_id', 'type', 'changes', 'condition', 'reason'])]
class EquipmentEvent extends Model
{
    public const null UPDATED_AT = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => EquipmentEventType::class,
            'changes' => 'array',
            'condition' => EquipmentCondition::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<EquipmentLoan, $this> */
    public function loan(): BelongsTo
    {
        return $this->belongsTo(EquipmentLoan::class, 'equipment_loan_id');
    }
}
