<?php

namespace App\Http\Controllers;

use App\Models\ExpenseReport;
use App\Models\Requisition;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AuthorizationController extends Controller
{
    /**
     * Requisitions and expense reports awaiting the signed-in user's decision.
     */
    public function index(#[CurrentUser] User $user): Response
    {
        $canAuthorizeRequisitions = Gate::any(['approve team requisitions', 'approve requisitions']);
        $canCoordinateReports = $user->can('approve team expense reports');
        $canManageReports = $user->can('review expense reports');
        $canReviewReports = ($canCoordinateReports || $canManageReports)
            && $user->can('view all requisitions');

        abort_unless($canAuthorizeRequisitions || $canReviewReports, 403);

        return Inertia::render('authorizations/index', [
            'requisitions' => $canAuthorizeRequisitions ? Requisition::query()
                ->awaitingDecisionBy($user)
                ->with(['requester:id,name', 'project:id,code,name'])
                ->orderBy('submitted_at')
                ->get()
                ->map(fn (Requisition $requisition): array => [
                    'id' => $requisition->id,
                    'number' => $requisition->number,
                    'is_deductible' => $requisition->is_deductible,
                    'requester' => $requisition->requester?->name,
                    'project' => $requisition->project?->only(['code', 'name']),
                    'service_description' => $requisition->service_description,
                    'starts_on' => $requisition->starts_on->toDateString(),
                    'ends_on' => $requisition->ends_on->toDateString(),
                    'submitted_at' => $requisition->submitted_at?->toIso8601String(),
                    'stage' => $requisition->currentApprovalStage()?->label(),
                    'total' => $requisition->approved_amount,
                ]) : [],
            'expenseReports' => $canReviewReports ? ExpenseReport::query()
                ->awaitingReviewBy($user)
                ->with(['requisition:id,number,requester_id,is_deductible', 'requisition.requester:id,name'])
                ->withExists('coordinatorApprovals')
                ->withSum('expenses', 'total_amount')
                ->withCasts(['expenses_sum_total_amount' => 'decimal:2'])
                ->orderBy('submitted_at')
                ->orderBy('id')
                ->get()
                ->map(fn (ExpenseReport $report): array => [
                    'id' => $report->id,
                    'sequence' => $report->sequence,
                    'requisition' => $report->requisition?->number,
                    'is_deductible' => $report->requisition->is_deductible ?? true,
                    'requester' => $report->requisition?->requester?->name,
                    'submitted_at' => $report->submitted_at?->toIso8601String(),
                    'stage' => $report->currentApprovalStage()?->label(),
                    'total' => $report->getAttribute('expenses_sum_total_amount') ?? '0.00',
                ]) : [],
        ]);
    }
}
