<?php

namespace App\Services\Reports;

use App\Enums\ExpenseReportStatus;
use App\Enums\RequisitionStatus;
use App\Models\Requisition;
use App\Services\Requisitions\CalculateRequisitionSettlement;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder;

/**
 * The money employees received and have not settled yet, as of today: every requisition not closed that has
 * its advance deposited or an expense report (docs/reglas-de-negocio.md#reportes). The ones only waiting
 * for the deposit are on the balances page.
 */
class PendingBalancesReport
{
    public function __construct(private CalculateRequisitionSettlement $calculateSettlement) {}

    /**
     * @return array{
     *     requisitions: list<array{id: int, number: string, is_deductible: bool, requester: string|null, project: string|null, ends_on: string, due_on: string, is_overdue: bool, situation: string, deposited: string, spent: string, pending_balance: string}>,
     *     summary: array{unreported: string, overdue: int, ready: int},
     * }
     */
    public function handle(): array
    {
        $requisitions = array_values(Requisition::query()
            ->whereIn('status', [RequisitionStatus::Approved, RequisitionStatus::AdvanceReceived])
            ->where(fn (Builder $query) => $query
                ->where('status', RequisitionStatus::AdvanceReceived)
                ->orWhereHas('expenseReports'))
            ->with(['requester:id,name', 'project:id,name', 'expenseReports:id,requisition_id,status'])
            ->orderBy('ends_on')
            ->get()
            ->map(function (Requisition $requisition): array {
                $settlement = $this->calculateSettlement->handle($requisition);
                $situation = $this->situation($requisition);
                $dueOn = $requisition->expenseReportDueOn();

                return [
                    'id' => $requisition->id,
                    'number' => $requisition->number,
                    'is_deductible' => $requisition->is_deductible,
                    'requester' => $requisition->requester?->name,
                    'project' => $requisition->project?->name,
                    'ends_on' => $requisition->ends_on->toDateString(),
                    'due_on' => $dueOn->toDateString(),
                    'is_overdue' => $situation === 'not_reported' && today()->gt($dueOn),
                    'situation' => $situation,
                    'deposited' => $settlement['advances'],
                    'spent' => $settlement['approved_expenses'],
                    'pending_balance' => $settlement['pending_balance'],
                ];
            })
            ->all());

        $unreported = BigDecimal::zero();

        foreach ($requisitions as $requisition) {
            if ($requisition['situation'] !== 'ready') {
                $unreported = $unreported->plus($requisition['pending_balance']);
            }
        }

        return [
            'requisitions' => $requisitions,
            'summary' => [
                'unreported' => (string) $unreported->toScale(2),
                'overdue' => count(array_filter($requisitions, fn (array $requisition): bool => $requisition['is_overdue'])),
                'ready' => count(array_filter($requisitions, fn (array $requisition): bool => $requisition['situation'] === 'ready')),
            ],
        ];
    }

    /**
     * ready: an approved report and nothing left in review, so the manager can settle it.
     * in_review: a report was sent and waits for a decision. not_reported: nothing sent yet.
     */
    private function situation(Requisition $requisition): string
    {
        $statuses = $requisition->expenseReports->pluck('status');

        return match (true) {
            $statuses->contains(ExpenseReportStatus::Submitted) => 'in_review',
            $statuses->contains(ExpenseReportStatus::Approved) && ! $statuses->contains(ExpenseReportStatus::Draft) => 'ready',
            default => 'not_reported',
        };
    }
}
