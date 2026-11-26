<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\ExpenseRateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $amount
 */
#[Fillable(['expense_type_id', 'name', 'amount', 'valid_from', 'valid_until'])]
class ExpenseRate extends Model
{
    /** @use HasFactory<ExpenseRateFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'valid_from' => 'date:Y-m-d',
            'valid_until' => 'date:Y-m-d',
        ];
    }

    /**
     * Rates in force on a date: they started on or before it and have not ended before it.
     *
     * @param  Builder<ExpenseRate>  $query
     */
    public function scopeValidOn(Builder $query, CarbonInterface $date): void
    {
        $query->whereDate('valid_from', '<=', $date)
            ->where(fn (Builder $query) => $query
                ->whereNull('valid_until')
                ->orWhereDate('valid_until', '>=', $date));
    }

    /** @return BelongsTo<ExpenseType, $this> */
    public function expenseType(): BelongsTo
    {
        return $this->belongsTo(ExpenseType::class);
    }
}
