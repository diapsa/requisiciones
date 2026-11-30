<?php

namespace App\Http\Controllers;

use App\Enums\ExpenseReportStatus;
use App\Enums\PaymentType;
use App\Enums\RequisitionStatus;
use App\Models\Payment;
use App\Models\Requisition;
use App\Models\User;
use App\Services\Requisitions\CalculateRequisitionSettlement;
use Brick\Math\BigDecimal;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class BalanceController extends Controller
{
    /**
     * Advances the manager still has to deposit and balances ready to settle.
     * Sums run in PHP with exact decimals; the settlement calculation queries each requisition,
     * which is fine at DIAPSA's volume.
     */
    public function index(#[CurrentUser] User $user, CalculateRequisitionSettlement $calculateSettlement): Response
    {
        $pendingDeposits = Requisition::query()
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
            ->get()
            ->map(function (Requisition $requisition): ?array {
                $deposited = $requisition->payments->reduce(
                    fn (BigDecimal $total, Payment $payment): BigDecimal => $total->plus($payment->amount),
                    BigDecimal::zero(),
                );
                $missing = BigDecimal::of($requisition->approved_amount ?? '0')->minus($deposited);

                if (! $missing->isPositive()) {
                    return null;
                }

                return [
                    'id' => $requisition->id,
                    'number' => $requisition->number,
                    'requester' => $requisition->requester?->name,
                    'project' => $requisition->project?->only(['code', 'name']),
                    'starts_on' => $requisition->starts_on->toDateString(),
                    'ends_on' => $requisition->ends_on->toDateString(),
                    'approved_amount' => $requisition->approved_amount,
                    'deposited_amount' => (string) $deposited->toScale(2),
                    'missing_amount' => (string) $missing->toScale(2),
                    'bank_account' => $requisition->bankAccount?->only(['bank_name', 'account_number']),
                ];
            })
            ->filter()
            ->values();

        $pendingSettlements = Requisition::query()
            ->readyForSettlement()
            ->where('requester_id', '!=', $user->id)
            ->with(['requester:id,name', 'project:id,code,name'])
            ->orderBy('ends_on')
            ->get()
            ->map(fn (Requisition $requisition): array => [
                'id' => $requisition->id,
                'number' => $requisition->number,
                'requester' => $requisition->requester?->name,
                'project' => $requisition->project?->only(['code', 'name']),
                ...$calculateSettlement->handle($requisition),
            ]);

        return Inertia::render('balances/index', [
            'pendingDeposits' => $pendingDeposits,
            'pendingSettlements' => $pendingSettlements,
            'summary' => $this->summary($pendingDeposits, $pendingSettlements),
        ]);
    }

    /**
     * Totals for the summary cards: advances to deposit, money DIAPSA owes and money employees return.
     *
     * @param  Collection<int, array{missing_amount: string}>  $pendingDeposits
     * @param  Collection<int, array{pending_balance: string}>  $pendingSettlements
     * @return array{to_deposit: string, to_reimburse: string, to_recover: string}
     */
    private function summary(Collection $pendingDeposits, Collection $pendingSettlements): array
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
