<?php

namespace App\Http\Controllers;

use App\Enums\ExpenseReportStatus;
use App\Models\ExpenseReport;
use App\Models\Requisition;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Builder;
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
                ->where('status', ExpenseReportStatus::Submitted)
                ->whereHas('requisition', fn (Builder $query) => $query
                    ->where('requester_id', '!=', $user->id))
                ->when(
                    ! $canCoordinateReports,
                    fn (Builder $query) => $query->whereHas('coordinatorApprovals'),
                )
                ->when(
                    ! $canManageReports,
                    fn (Builder $query) => $query->whereDoesntHave('coordinatorApprovals'),
                )
                ->with(['requisition:id,number,requester_id', 'requisition.requester:id,name'])
                ->withExists('coordinatorApprovals')
                ->orderBy('submitted_at')
                ->orderBy('id')
                ->get()
                ->map(fn (ExpenseReport $report): array => [
                    'id' => $report->id,
                    'sequence' => $report->sequence,
                    'requisition' => $report->requisition?->number,
                    'requester' => $report->requisition?->requester?->name,
                    'stage' => $report->currentApprovalStage()?->label(),
                ]) : [],
        ]);
    }
}
