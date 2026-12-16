<?php

namespace App\Services\Requisitions;

use App\Enums\ExpenseReportStatus;
use App\Enums\PaymentType;
use App\Models\Expense;
use App\Models\Requisition;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder;

class CalculateRequisitionSettlement
{
    /**
     * A refund the requester registered already lowers the pending balance, before the manager checks it; a rejected one does not.
     *
     * @return array{advances: string, approved_expenses: string, balance: string, pending_balance: string}
     */
    public function handle(Requisition $requisition): array
    {
        $paymentsByType = [];

        foreach ($requisition->payments()->notRejected()->get(['type', 'amount']) as $payment) {
            $type = $payment->type->value;
            $paymentsByType[$type] = ($paymentsByType[$type] ?? BigDecimal::zero())
                ->plus($payment->amount);
        }

        $paid = static fn (PaymentType $type): BigDecimal => $paymentsByType[$type->value] ?? BigDecimal::zero();

        $approvedExpenses = BigDecimal::zero();

        foreach (Expense::query()
            ->whereHas('expenseReport', fn (Builder $query) => $query
                ->where('requisition_id', $requisition->id)
                ->where('status', ExpenseReportStatus::Approved->value))
            ->cursor() as $expense) {
            $approvedExpenses = $approvedExpenses->plus($expense->total_amount);
        }

        $advances = $paid(PaymentType::Advance);
        $balance = $advances->minus($approvedExpenses);

        $pending = $balance
            ->minus($paid(PaymentType::Refund))
            ->minus($paid(PaymentType::PayrollDeduction))
            ->plus($paid(PaymentType::Reimbursement));

        return [
            'advances' => (string) $advances->toScale(2),
            'approved_expenses' => (string) $approvedExpenses->toScale(2),
            'balance' => (string) $balance->toScale(2),
            'pending_balance' => (string) $pending->toScale(2),
        ];
    }
}
