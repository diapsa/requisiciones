<?php

namespace App\Http\Controllers\ExpenseReports;

use App\Enums\ExpenseReportStatus;
use App\Http\Controllers\Controller;
use App\Models\ExpenseReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ExpenseReportSubmissionController extends Controller
{
    /**
     * Send a draft report to review. From here the requester can no longer change it.
     */
    public function store(ExpenseReport $expenseReport): RedirectResponse
    {
        DB::transaction(function () use ($expenseReport): void {
            $report = ExpenseReport::query()
                ->whereKey($expenseReport->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize('update', $report);

            if (! $report->expenses()->exists()) {
                throw ValidationException::withMessages(['expenseReport' => 'Agrega al menos un gasto antes de enviarla.']);
            }

            $report->update([
                'status' => ExpenseReportStatus::Submitted,
                'submitted_at' => now(),
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => "Se envió la comprobación {$expenseReport->sequence} a revisión."]);

        return to_route('expense-reports.show', $expenseReport);
    }
}
