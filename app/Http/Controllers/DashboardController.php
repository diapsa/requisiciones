<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalDecision;
use App\Enums\ExpenseReportStatus;
use App\Enums\PaymentType;
use App\Enums\RequisitionStatus;
use App\Models\EquipmentLoan;
use App\Models\ExpenseReport;
use App\Models\Payment;
use App\Models\Requisition;
use App\Models\User;
use App\Services\Balances\ListPendingBalances;
use App\Services\Equipment\ListPendingEquipment;
use App\Services\Requisitions\CalculateRequisitionSettlement;
use App\Services\VehicleInspections\ListAssignedInspections;
use App\Services\VehicleInspections\ListPendingArrivals;
use App\Services\Vehicles\ListDueServices;
use App\Services\Vehicles\ListExpiringDocuments;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Kinds of pending work of the requester, the most urgent first.
     */
    private const ATTENTION_ORDER = ['returned', 'report_rejected', 'refund_rejected', 'report_due', 'report_draft', 'refund', 'deposit', 'draft'];

    /** How many rows each list of the panel shows. */
    private const LIST_LIMIT = 5;

    public function __construct(private CalculateRequisitionSettlement $calculateSettlement) {}

    /**
     * The panel of the signed-in user: their own pending work, vehicle checks and equipment for everyone, plus the
     * authorizations, the money to move, the vehicle services, insurance and verification and the equipment to look after
     * for the roles that handle them.
     */
    public function index(
        #[CurrentUser] User $user,
        ListPendingBalances $listPendingBalances,
        ListAssignedInspections $listAssignedInspections,
        ListPendingArrivals $listPendingArrivals,
        ListDueServices $listDueServices,
        ListExpiringDocuments $listExpiringDocuments,
        ListPendingEquipment $listPendingEquipment,
    ): Response {
        $attention = $this->attention($user);

        return Inertia::render('dashboard', [
            'counts' => [
                'in_approval' => $user->requisitions()->where('status', RequisitionStatus::Submitted)->count(),
                'awaiting_deposit' => $attention->where('type', 'deposit')->count(),
                'to_report' => $attention->whereIn('type', ['report_due', 'report_draft', 'report_rejected'])->count(),
            ],
            'attention' => $attention->take(self::LIST_LIMIT)->values(),
            'attentionTotal' => $attention->count(),
            'assignedInspections' => $listAssignedInspections->handle($user),
            'pendingArrivals' => $listPendingArrivals->handle($user),
            'dueServices' => $user->can('manage vehicle maintenances') ? $listDueServices->handle() : [],
            'expiringDocuments' => $user->can('manage vehicle maintenances') ? $listExpiringDocuments->handle() : [],
            'unconfirmedEquipment' => EquipmentLoan::query()
                ->awaitingConfirmationBy($user)
                ->with(['equipment:id,name', 'requisition:id,number'])
                ->orderBy('handed_out_at')
                ->get()
                ->map(fn (EquipmentLoan $loan): array => [
                    'id' => $loan->id,
                    'equipment' => $loan->equipment?->name,
                    'requisition_id' => $loan->requisition_id,
                    'number' => $loan->requisition?->number,
                ]),
            'pendingEquipment' => $user->can('manage equipment')
                ? array_map(count(...), $listPendingEquipment->handle())
                : null,
            'recentRequisitions' => $this->recentRequisitions($user),
            'approvals' => Gate::any(['approve team requisitions', 'approve requisitions'])
                ? $this->approvals($user)
                : null,
            'balances' => $user->can('close settlements')
                ? $this->balances($user, $listPendingBalances)
                : null,
        ]);
    }

    /**
     * What depends on the requester to move their own requisitions forward, the most urgent first.
     *
     * @return Collection<int, array{type: string, requisition_id: int, number: string, project: string|null, expense_report_id: int|null, report_sequence: int|null, detail: string|null, amount: string|null, date: string|null}>
     */
    private function attention(User $user): Collection
    {
        $items = [];
        $today = CarbonImmutable::today();

        $requisitions = $user->requisitions()
            ->whereIn('status', [RequisitionStatus::Draft, RequisitionStatus::Approved, RequisitionStatus::AdvanceReceived])
            ->with([
                'project:id,name',
                'approvals' => fn (MorphMany $query) => $query->latest('decided_at')->latest('id'),
                'expenseReports' => fn (HasMany $query) => $query->orderByDesc('sequence'),
            ])
            ->withExists(['payments' => fn (Builder $query) => $query->where('type', PaymentType::Advance)])
            ->get();

        foreach ($requisitions as $requisition) {
            if ($requisition->status === RequisitionStatus::Draft) {
                $lastDecision = $requisition->approvals->first();

                $items[] = $lastDecision?->decision === ApprovalDecision::Returned
                    ? $this->attentionItem('returned', $requisition, $lastDecision->decided_at, $lastDecision->comments)
                    : $this->attentionItem('draft', $requisition, $requisition->updated_at);

                continue;
            }

            $hasDeposit = (bool) $requisition->getAttribute('payments_exists');
            $hasApprovedReport = $requisition->expenseReports->contains('status', ExpenseReportStatus::Approved);

            if ($requisition->status === RequisitionStatus::Approved && ! $hasDeposit && ! $hasApprovedReport) {
                $items[] = $this->attentionItem('deposit', $requisition, $requisition->updated_at);
            }

            $latestReport = $requisition->expenseReports->first();

            if ($latestReport === null && $requisition->ends_on->lessThan($today)) {
                $items[] = $this->attentionItem('report_due', $requisition, $requisition->ends_on);
            } elseif ($latestReport?->status === ExpenseReportStatus::Draft) {
                $items[] = $this->attentionItem('report_draft', $requisition, $latestReport->updated_at, report: $latestReport);
            } elseif ($latestReport?->status === ExpenseReportStatus::Rejected) {
                $items[] = $this->attentionItem('report_rejected', $requisition, $latestReport->updated_at, report: $latestReport);
            } elseif ($latestReport?->status === ExpenseReportStatus::Approved && $requisition->settlementBlocker() === null) {
                $refund = $this->refundAttention($requisition, $latestReport);

                if ($refund !== null) {
                    $items[] = $refund;
                }
            }
        }

        return collect($items)->sortBy([
            fn (array $first, array $second): int => array_search($first['type'], self::ATTENTION_ORDER, true)
                <=> array_search($second['type'], self::ATTENTION_ORDER, true),
            fn (array $first, array $second): int => $first['date'] <=> $second['date'],
        ])->values();
    }

    /**
     * The leftover of the advance the requester still has to return, with the reason when their last refund was rejected.
     *
     * @return array{type: string, requisition_id: int, number: string, project: string|null, expense_report_id: int|null, report_sequence: int|null, detail: string|null, amount: string|null, date: string|null}|null
     */
    private function refundAttention(Requisition $requisition, ExpenseReport $latestReport): ?array
    {
        $pending = $this->calculateSettlement->handle($requisition)['pending_balance'];

        if (! BigDecimal::of($pending)->isPositive()) {
            return null;
        }

        /** @var Payment|null $lastRefund */
        $lastRefund = $requisition->payments()->where('type', PaymentType::Refund)->latest('id')->first();
        $rejection = $lastRefund?->rejection();

        return $rejection === null
            ? $this->attentionItem('refund', $requisition, $latestReport->updated_at, amount: $pending)
            : $this->attentionItem('refund_rejected', $requisition, $rejection->decided_at, $rejection->comments, amount: $pending);
    }

    /**
     * One row of "Requieren tu atención". The page writes the text and the link from the type.
     *
     * @return array{type: string, requisition_id: int, number: string, project: string|null, expense_report_id: int|null, report_sequence: int|null, detail: string|null, amount: string|null, date: string|null}
     */
    private function attentionItem(
        string $type,
        Requisition $requisition,
        ?CarbonInterface $date,
        ?string $detail = null,
        ?ExpenseReport $report = null,
        ?string $amount = null,
    ): array {
        return [
            'type' => $type,
            'requisition_id' => $requisition->id,
            'number' => $requisition->number,
            'project' => $requisition->project?->name,
            'expense_report_id' => $report?->id,
            'report_sequence' => $report?->sequence,
            'detail' => $detail,
            'amount' => $amount,
            'date' => $date?->toIso8601String(),
        ];
    }

    /**
     * The user's latest requisitions, in the same shape as the requisitions list.
     *
     * @return array<int, array<string, mixed>>
     */
    private function recentRequisitions(User $user): array
    {
        return $user->requisitions()
            ->with('project:id,code,name')
            ->latest('id')
            ->limit(self::LIST_LIMIT)
            ->get()
            ->map(fn (Requisition $requisition): array => [
                'id' => $requisition->id,
                'number' => $requisition->number,
                'is_deductible' => $requisition->is_deductible,
                'status' => $requisition->status->value,
                'status_label' => $requisition->status->label(),
                'requester' => $user->name,
                'project' => $requisition->project?->only(['code', 'name']),
                'service_description' => $requisition->service_description,
                'starts_on' => $requisition->starts_on->toDateString(),
                'ends_on' => $requisition->ends_on->toDateString(),
                'total' => $requisition->approved_amount,
            ])
            ->all();
    }

    /**
     * How many requisitions and expense reports wait for the user's decision, and the requisitions that have waited the longest.
     *
     * @return array{requisitions_count: int, expense_reports_count: int, oldest: array<int, array<string, mixed>>}
     */
    private function approvals(User $user): array
    {
        $awaitingDecision = Requisition::query()->awaitingDecisionBy($user);

        return [
            'requisitions_count' => (clone $awaitingDecision)->count(),
            'expense_reports_count' => ExpenseReport::query()->awaitingReviewBy($user)->count(),
            'oldest' => $awaitingDecision
                ->with('requester:id,name')
                ->orderBy('submitted_at')
                ->limit(self::LIST_LIMIT)
                ->get()
                ->map(fn (Requisition $requisition): array => [
                    'id' => $requisition->id,
                    'number' => $requisition->number,
                    'requester' => $requisition->requester?->name,
                    'submitted_at' => $requisition->submitted_at?->toIso8601String(),
                    'total' => $requisition->approved_amount,
                ])
                ->all(),
        ];
    }

    /**
     * The totals of "Depósitos y saldos" and how many requisitions are ready to settle.
     *
     * @return array{summary: array{to_deposit: string, to_reimburse: string, to_recover: string}, ready_to_settle: int}
     */
    private function balances(User $user, ListPendingBalances $listPendingBalances): array
    {
        $pendingBalances = $listPendingBalances->handle($user);

        return [
            'summary' => $pendingBalances['summary'],
            'ready_to_settle' => count($pendingBalances['pendingSettlements']),
        ];
    }
}
