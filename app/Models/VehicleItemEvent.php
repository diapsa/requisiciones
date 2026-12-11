<?php

namespace App\Models;

use App\Enums\VehicleItemEventType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Something that happened to an article of a vehicle: who did it, when, what changed and why
 * (docs/reglas-de-negocio.md#inventario-del-vehículo). It is never edited or deleted.
 *
 * @property int $id
 * @property int $vehicle_id
 * @property int $vehicle_item_id
 * @property string $item_name
 * @property int|null $vehicle_inspection_id The trip it happened on.
 * @property VehicleItemEventType $type
 * @property list<array{field: string, from: string|null, to: string|null}> $changes In the words of that moment.
 * @property string|null $reason
 * @property CarbonImmutable $created_at
 */
#[Fillable(['vehicle_id', 'vehicle_item_id', 'item_name', 'vehicle_inspection_id', 'user_id', 'type', 'changes', 'reason'])]
class VehicleItemEvent extends Model
{
    public const null UPDATED_AT = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => VehicleItemEventType::class,
            'changes' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<VehicleInspection, $this> */
    public function vehicleInspection(): BelongsTo
    {
        return $this->belongsTo(VehicleInspection::class);
    }
}
