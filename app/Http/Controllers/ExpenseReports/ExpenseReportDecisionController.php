<?php

namespace App\Http\Controllers\ExpenseReports;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStage;
use App\Http\Controllers\Controller;
use App\Http\Requests\DecideExpenseReportRequest;
use App\Models\ExpenseReport;
use App\Models\User;
use App\Services\ExpenseReports\DecideExpenseReport;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ExpenseReportDecisionController extends Controller
{
    public function store(
        DecideExpenseReportRequest $request,
        ExpenseReport $expenseReport,
        #[CurrentUser] User $user,
        DecideExpenseReport $decideExpenseReport,
    ): RedirectResponse {
        $stage = $request->expectedStage();
        $decision = $request->decision();

        $decideExpenseReport->handle($expenseReport, $user, $stage, $decision, $request->comments());

        $message = match (true) {
            $decision === ApprovalDecision::Rejected => 'Se rechazó la comprobación.',
            $stage === ApprovalStage::Coordinator => 'Se autorizó y pasó a revisión del gerente.',
            default => 'Se autorizó la comprobación.',
        };

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('expense-reports.show', $expenseReport);
    }
}
