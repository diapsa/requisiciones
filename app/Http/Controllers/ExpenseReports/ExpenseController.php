<?php

namespace App\Http\Controllers\ExpenseReports;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveExpenseRequest;
use App\Models\Expense;
use App\Models\ExpenseReport;
use App\Services\ExpenseReports\SaveExpense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

/**
 * The expenses of a draft report. SaveExpenseRequest checks the policy before validating.
 */
class ExpenseController extends Controller
{
    /**
     * Add an invoice or ticket to the report.
     */
    public function store(SaveExpenseRequest $request, ExpenseReport $expenseReport, SaveExpense $saveExpense): RedirectResponse
    {
        $saveExpense->handle($expenseReport, new Expense, $request->expenseAttributes(), $request->receipt(), $request->xml());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Gasto agregado.']);

        return to_route('expense-reports.show', $expenseReport);
    }

    /**
     * Change an expense of the report; files not uploaded again are kept.
     */
    public function update(SaveExpenseRequest $request, ExpenseReport $expenseReport, Expense $expense, SaveExpense $saveExpense): RedirectResponse
    {
        $saveExpense->handle($expenseReport, $expense, $request->expenseAttributes(), $request->receipt(), $request->xml());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Gasto actualizado.']);

        return to_route('expense-reports.show', $expenseReport);
    }

    /**
     * Remove an expense and its files from the report.
     */
    public function destroy(ExpenseReport $expenseReport, Expense $expense): RedirectResponse
    {
        $paths = DB::transaction(function () use ($expenseReport, $expense): array {
            $report = ExpenseReport::query()
                ->whereKey($expenseReport->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize('update', $report);

            $currentExpense = $report->expenses()->whereKey($expense->getKey())->firstOrFail();
            $paths = array_values(array_filter([$currentExpense->receipt_path, $currentExpense->xml_path]));

            $currentExpense->delete();

            return $paths;
        });

        Storage::disk(SaveExpense::FileDisk)->delete($paths);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Gasto eliminado.']);

        return to_route('expense-reports.show', $expenseReport);
    }
}
