<?php

namespace App\Services\ExpenseReports;

use App\Enums\ExpenseReportStatus;
use App\Models\Expense;
use App\Models\ExpenseType;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder;

class CompareRequisitionBudget
{
    /**
     * What was authorized against what has been reported, by expense type (docs/reglas-de-negocio.md#comprobación),
     * and the balance against the deposits. Rejected reports do not count. A negative available amount means that
     * expense type went over its budget; a positive balance is money the requester has to give back.
     *
     * @return array{
     *     rows: list<array{expense_type_id: int, expense_type: string, budgeted: string, spent: string, available: string}>,
     *     budgeted: string,
     *     spent: string,
     *     deposited: string,
     *     balance: string
     * }
     */
    public function handle(Requisition $requisition): array
    {
        /** @var array<int, BigDecimal> $budgeted */
        $budgeted = [];
        /** @var array<int, BigDecimal> $spent */
        $spent = [];

        foreach ($requisition->items()->get(['expense_type_id', 'amount']) as $item) {
            /** @var RequisitionItem $item */
            $budgeted[$item->expense_type_id] = ($budgeted[$item->expense_type_id] ?? BigDecimal::zero())->plus($item->amount);
        }

        $expenses = Expense::query()
            ->whereHas('expenseReport', fn (Builder $reports) => $reports
                ->whereBelongsTo($requisition)
                ->where('status', '!=', ExpenseReportStatus::Rejected))
            ->get(['expense_type_id', 'total_amount']);

        foreach ($expenses as $expense) {
            $spent[$expense->expense_type_id] = ($spent[$expense->expense_type_id] ?? BigDecimal::zero())->plus($expense->total_amount);
        }

        $expenseTypes = ExpenseType::query()
            ->whereKey(array_keys($budgeted + $spent))
            ->orderBy('sort_order')
            ->get(['id', 'name']);

        $rows = array_values($expenseTypes->map(function (ExpenseType $expenseType) use ($budgeted, $spent): array {
            $typeBudget = $budgeted[$expenseType->id] ?? BigDecimal::zero();
            $typeSpent = $spent[$expenseType->id] ?? BigDecimal::zero();

            return [
                'expense_type_id' => $expenseType->id,
                'expense_type' => $expenseType->name,
                'budgeted' => (string) $typeBudget->toScale(2),
                'spent' => (string) $typeSpent->toScale(2),
                'available' => (string) $typeBudget->minus($typeSpent)->toScale(2),
            ];
        })->all());

        $totalSpent = array_reduce($spent, fn (BigDecimal $total, BigDecimal $amount): BigDecimal => $total->plus($amount), BigDecimal::zero());
        $deposited = BigDecimal::of($requisition->depositedAmount());

        return [
            'rows' => $rows,
            'budgeted' => (string) array_reduce($budgeted, fn (BigDecimal $total, BigDecimal $amount): BigDecimal => $total->plus($amount), BigDecimal::zero())->toScale(2),
            'spent' => (string) $totalSpent->toScale(2),
            'deposited' => (string) $deposited->toScale(2),
            'balance' => (string) $deposited->minus($totalSpent)->toScale(2),
        ];
    }
}
