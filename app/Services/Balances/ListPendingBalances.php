<?php

namespace App\Services\Balances;

use App\Enums\ExpenseReportStatus;
use App\Enums\PaymentType;
use App\Enums\RequisitionStatus;
use App\Models\Payment;
use App\Models\Requisition;
use App\Models\User;
use App\Services\Requisitions\CalculateRequisitionSettlement;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Advances the manager still has to deposit and balances ready to settle, with their totals.
 * Sums run in PHP with exact decimals; the settlement calculation queries each requisition,
 * which is fine at DIAPSA's volume.
 */
class ListPendingBalances
{
    public function __construct(private CalculateRequisitionSettlement $calculateSettlement) {}

    /**
     * @return array{
     *     pendingDeposits: list<array{id: int, number: string, is_deductible: bool, requester: string|null, project: array<string, mixed>|null, starts_on: string, ends_on: string, approved_amount: string|null, deposited_amount: string, missing_amount: string, bank_account: array<string, mixed>|null}>,
     *     pendingSettlements: array<int, array{id: int, number: string, is_deductible: bool, requester: string|null, project: array<string, mixed>|null, advances: string, approved_expenses: string, balance: string, pending_balance: string, refund_to_review: string|null}>,
     *     summary: array{to_deposit: string, to_reimburse: string, to_recover: string},
     * }
     */
    public function handle(User $manager): array
    {
        $pendingDeposits = $this->pendingDeposits();
        $pendingSettlements = $this->pendingSettlements($manager);

        return [
            'pendingDeposits' => $pendingDeposits,
            'pendingSettlements' => $pendingSettlements,
            'summary' => $this->summary($pendingDeposits, $pendingSettlements),
        ];
    }

    /**
     * Authorized advances still missing money, oldest first.
     *
     * @return list<array{id: int, number: string, is_deductible: bool, requester: string|null, project: array<string, mixed>|null, starts_on: string, ends_on: string, approved_amount: string|null, deposited_amount: string, missing_amount: string, bank_account: array<string, mixed>|null}>
     */
    private function pendingDeposits(): array
    {
        $pendingDeposits = [];

        $requisitions = Requisition::query()
            ->whereIn('status', [RequisitionStatus::Approved, RequisitionStatus::AdvanceReceived])
            ->whereDoesntHave('expenseReports', fn (Builder $query) => $query
                ->where('status', ExpenseReportStatus::Approved))
            ->with([
                'payments' => fn (HasMany $query) => $query
                    ->where('type', PaymentType::Advance)
                    ->select(['id', 'requisition_id', 'amount']),
                'requester:id,name',
                'project:id,code,name',
                'bankAccount:id,bank_name,account_number',
            ])
            ->orderBy('submitted_at')
            ->get();

        foreach ($requisitions as $requisition) {
            $deposited = $this->total($requisition->payments);
            $missing = BigDecimal::of($requisition->approved_amount ?? '0')->minus($deposited);

            if (! $missing->isPositive()) {
                continue;
            }

            $pendingDeposits[] = [
                'id' => $requisition->id,
                'number' => $requisition->number,
                'is_deductible' => $requisition->is_deductible,
                'requester' => $requisition->requester?->name,
                'project' => $requisition->project?->only(['code', 'name']),
                'starts_on' => $requisition->starts_on->toDateString(),
                'ends_on' => $requisition->ends_on->toDateString(),
                'approved_amount' => $requisition->approved_amount,
                'deposited_amount' => (string) $deposited->toScale(2),
                'missing_amount' => (string) $missing->toScale(2),
                'bank_account' => $requisition->bankAccount?->only(['bank_name', 'account_number']),
            ];
        }

        return $pendingDeposits;
    }

    /**
     * Requisitions of other people ready to settle, by the date the trip ended, with what the requester says they
     * already returned and the manager still has to check.
     *
     * @return array<int, array{id: int, number: string, is_deductible: bool, requester: string|null, project: array<string, mixed>|null, advances: string, approved_expenses: string, balance: string, pending_balance: string, refund_to_review: string|null}>
     */
    private function pendingSettlements(User $manager): array
    {
        return Requisition::query()
            ->readyForSettlement()
            ->where('requester_id', '!=', $manager->id)
            ->with([
                'payments' => fn (HasMany $query) => $query
                    ->where('type', PaymentType::Refund)
                    ->notRejected()
                    ->select(['id', 'requisition_id', 'amount']),
                'requester:id,name',
                'project:id,code,name',
            ])
            ->orderBy('ends_on')
            ->get()
            ->map(fn (Requisition $requisition): array => [
                'id' => $requisition->id,
                'number' => $requisition->number,
                'is_deductible' => $requisition->is_deductible,
                'requester' => $requisition->requester?->name,
                'project' => $requisition->project?->only(['code', 'name']),
                ...$this->calculateSettlement->handle($requisition),
                'refund_to_review' => $requisition->payments->isEmpty()
                    ? null
                    : (string) $this->total($requisition->payments)->toScale(2),
            ])
            ->all();
    }

    /**
     * @param  iterable<Payment>  $payments
     */
    private function total(iterable $payments): BigDecimal
    {
        $total = BigDecimal::zero();

        foreach ($payments as $payment) {
            $total = $total->plus($payment->amount);
        }

        return $total;
    }

    /**
     * Totals for the summary cards: advances to deposit, money DIAPSA owes and money employees return.
     *
     * @param  iterable<array{missing_amount: string}>  $pendingDeposits
     * @param  iterable<array{pending_balance: string}>  $pendingSettlements
     * @return array{to_deposit: string, to_reimburse: string, to_recover: string}
     */
    private function summary(iterable $pendingDeposits, iterable $pendingSettlements): array
    {
        $toDeposit = BigDecimal::zero();
        $toReimburse = BigDecimal::zero();
        $toRecover = BigDecimal::zero();

        foreach ($pendingDeposits as $deposit) {
            $toDeposit = $toDeposit->plus($deposit['missing_amount']);
        }

        foreach ($pendingSettlements as $settlement) {
            $pending = BigDecimal::of($settlement['pending_balance']);

            if ($pending->isPositive()) {
                $toRecover = $toRecover->plus($pending);
            } elseif ($pending->isNegative()) {
                $toReimburse = $toReimburse->plus($pending->abs());
            }
        }

        return [
            'to_deposit' => (string) $toDeposit->toScale(2),
            'to_reimburse' => (string) $toReimburse->toScale(2),
            'to_recover' => (string) $toRecover->toScale(2),
        ];
    }
}
