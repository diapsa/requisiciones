<?php

namespace App\Services\Reports;

use App\Enums\ExpenseReportStatus;
use App\Enums\PaymentType;
use App\Enums\RequisitionStatus;
use App\Models\ExpenseType;
use App\Models\Payment;
use App\Models\Requisition;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * What each project cost in a period, by the date the requisitions were requested
 * (docs/reglas-de-negocio.md#reportes). Sums run in PHP with exact decimals.
 */
class ProjectSpendingReport
{
    /**
     * Only requisitions that were authorized count; drafts, sent, rejected and cancelled ones do not.
     */
    public const array Statuses = [RequisitionStatus::Approved, RequisitionStatus::AdvanceReceived, RequisitionStatus::Closed];

    /**
     * @return array{
     *     projects: list<array{id: int, code: string, name: string, requisitions: int, authorized: string, deposited: string, spent: string, difference: string, expense_types: list<array{name: string, authorized: string, spent: string, difference: string}>}>,
     *     totals: array{requisitions: int, authorized: string, deposited: string, spent: string, difference: string},
     * }
     */
    public function handle(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $requisitions = Requisition::query()
            ->whereIn('status', self::Statuses)
            ->whereDate('requested_on', '>=', $from->toDateString())
            ->whereDate('requested_on', '<=', $to->toDateString())
            ->with([
                'project:id,code,name',
                'items:id,requisition_id,expense_type_id,amount',
                'payments' => fn (HasMany $payments) => $payments->where('type', PaymentType::Advance)->select(['id', 'requisition_id', 'amount']),
                'expenseReports' => fn (HasMany $reports) => $reports->where('status', ExpenseReportStatus::Approved)->select(['id', 'requisition_id']),
                'expenseReports.expenses:id,expense_report_id,expense_type_id,total_amount',
            ])
            ->get(['id', 'project_id', 'approved_amount']);

        $expenseTypes = ExpenseType::query()->orderBy('sort_order')->pluck('name', 'id');

        $projects = array_values($requisitions
            ->groupBy('project_id')
            ->map(fn (Collection $projectRequisitions): array => $this->project($projectRequisitions, $expenseTypes))
            ->sortBy('code')
            ->all());

        return ['projects' => $projects, 'totals' => $this->totals($projects)];
    }

    /**
     * @param  Collection<int, Requisition>  $requisitions
     * @param  Collection<int, string>  $expenseTypes
     * @return array{id: int, code: string, name: string, requisitions: int, authorized: string, deposited: string, spent: string, difference: string, expense_types: list<array{name: string, authorized: string, spent: string, difference: string}>}
     */
    private function project(Collection $requisitions, Collection $expenseTypes): array
    {
        $project = $requisitions->first()?->project;
        $authorizedByType = [];
        $spentByType = [];
        $authorized = BigDecimal::zero();
        $deposited = BigDecimal::zero();

        foreach ($requisitions as $requisition) {
            $authorized = $authorized->plus($requisition->approved_amount ?? '0');
            $deposited = $requisition->payments->reduce(fn (BigDecimal $total, Payment $payment): BigDecimal => $total->plus($payment->amount), $deposited);

            foreach ($requisition->items as $item) {
                $authorizedByType[$item->expense_type_id] = ($authorizedByType[$item->expense_type_id] ?? BigDecimal::zero())->plus($item->amount);
            }

            foreach ($requisition->expenseReports as $report) {
                foreach ($report->expenses as $expense) {
                    $spentByType[$expense->expense_type_id] = ($spentByType[$expense->expense_type_id] ?? BigDecimal::zero())->plus($expense->total_amount);
                }
            }
        }

        $spent = array_reduce($spentByType, fn (BigDecimal $total, BigDecimal $amount): BigDecimal => $total->plus($amount), BigDecimal::zero());
        $types = [];

        foreach ($expenseTypes as $typeId => $name) {
            if (! isset($authorizedByType[$typeId]) && ! isset($spentByType[$typeId])) {
                continue;
            }

            $typeAuthorized = $authorizedByType[$typeId] ?? BigDecimal::zero();
            $typeSpent = $spentByType[$typeId] ?? BigDecimal::zero();
            $types[] = [
                'name' => $name,
                'authorized' => $this->money($typeAuthorized),
                'spent' => $this->money($typeSpent),
                'difference' => $this->money($typeAuthorized->minus($typeSpent)),
            ];
        }

        return [
            'id' => (int) $project?->id,
            'code' => (string) $project?->code,
            'name' => (string) $project?->name,
            'requisitions' => $requisitions->count(),
            'authorized' => $this->money($authorized),
            'deposited' => $this->money($deposited),
            'spent' => $this->money($spent),
            'difference' => $this->money($authorized->minus($spent)),
            'expense_types' => $types,
        ];
    }

    /**
     * @param  iterable<array{requisitions: int, authorized: string, deposited: string, spent: string}>  $projects
     * @return array{requisitions: int, authorized: string, deposited: string, spent: string, difference: string}
     */
    private function totals(iterable $projects): array
    {
        $requisitions = 0;
        $authorized = BigDecimal::zero();
        $deposited = BigDecimal::zero();
        $spent = BigDecimal::zero();

        foreach ($projects as $project) {
            $requisitions += $project['requisitions'];
            $authorized = $authorized->plus($project['authorized']);
            $deposited = $deposited->plus($project['deposited']);
            $spent = $spent->plus($project['spent']);
        }

        return [
            'requisitions' => $requisitions,
            'authorized' => $this->money($authorized),
            'deposited' => $this->money($deposited),
            'spent' => $this->money($spent),
            'difference' => $this->money($authorized->minus($spent)),
        ];
    }

    private function money(BigDecimal $amount): string
    {
        return (string) $amount->toScale(2);
    }
}
