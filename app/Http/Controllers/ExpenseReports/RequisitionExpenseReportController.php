<?php

namespace App\Http\Controllers\ExpenseReports;

use App\Enums\ExpenseReportStatus;
use App\Http\Controllers\Controller;
use App\Models\ExpenseReport;
use App\Models\Requisition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class RequisitionExpenseReportController extends Controller
{
    /**
     * Open a new draft report for an authorized requisition, numbered after the previous ones (deleted drafts
     * included, so a number is never reused), and go to it.
     */
    public function store(Requisition $requisition): RedirectResponse
    {
        $expenseReport = DB::transaction(function () use ($requisition): ?ExpenseReport {
            $requisition = $requisition->lockForOpenMutation();
            Gate::authorize('createExpenseReport', $requisition);

            if (! $requisition->acceptsExpenseReports() || $requisition->draftExpenseReport() !== null) {
                return null;
            }

            return $requisition->expenseReports()->create([
                'sequence' => (int) $requisition->expenseReports()->withTrashed()->max('sequence') + 1,
                'status' => ExpenseReportStatus::Draft,
            ]);
        });

        if ($expenseReport === null) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Esta requisición no está autorizada o ya tiene una comprobación en borrador.']);

            return to_route('requisitions.show', $requisition);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Comprobación abierta. Agrega cada factura o ticket.']);

        return to_route('expense-reports.show', $expenseReport);
    }
}
