<?php

namespace App\Models;

use App\Enums\CalculationMethod;
use Database\Factories\ExpenseTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property CalculationMethod $calculation_method
 * @property string|null $cap_per_person most an invoice can be per person before it needs a justification
 */
#[Fillable(['code', 'name', 'calculation_method', 'default_unit', 'cap_per_person', 'is_requestable', 'sort_order'])]
class ExpenseType extends Model
{
    /** @use HasFactory<ExpenseTypeFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'calculation_method' => CalculationMethod::class,
            'cap_per_person' => 'decimal:2',
            'is_requestable' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Lucide icon that identifies the type in documents; types added later get a generic receipt.
     */
    public function icon(): string
    {
        return match ($this->code) {
            'fuel' => 'fuel',
            'tolls' => 'ticket',
            'meals' => 'utensils',
            'breakfast' => 'coffee',
            'pantry' => 'shopping-basket',
            'lodging' => 'bed-double',
            'materials' => 'package',
            'airfare' => 'plane',
            'bus_fare' => 'bus',
            'taxi' => 'car-taxi-front',
            'parking' => 'square-parking',
            'office_supplies' => 'paperclip',
            'courier' => 'truck',
            default => 'receipt',
        };
    }

    /** @return HasMany<ExpenseRate, $this> */
    public function expenseRates(): HasMany
    {
        return $this->hasMany(ExpenseRate::class);
    }

    /** @return HasMany<RequisitionItem, $this> */
    public function requisitionItems(): HasMany
    {
        return $this->hasMany(RequisitionItem::class);
    }

    /** @return HasMany<Expense, $this> */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
