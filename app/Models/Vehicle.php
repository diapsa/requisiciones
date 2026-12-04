<?php

namespace App\Models;

use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The decimal:2 casts always give numeric strings, such as "15.00".
 *
 * @property numeric-string $tank_capacity_liters
 * @property numeric-string $km_per_liter
 */
#[Fillable(['model', 'plate_number', 'tank_capacity_liters', 'km_per_liter', 'is_active'])]
class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tank_capacity_liters' => 'decimal:2',
            'km_per_liter' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<RequisitionItem, $this> */
    public function requisitionItems(): HasMany
    {
        return $this->hasMany(RequisitionItem::class);
    }

    /** @return HasMany<VehicleInspection, $this> */
    public function inspections(): HasMany
    {
        return $this->hasMany(VehicleInspection::class);
    }
}
