<?php

namespace App\Http\Controllers\ExpenseReports;

use App\Enums\ReceiptType;
use App\Http\Controllers\Controller;
use App\Models\Approval;
use App\Models\Expense;
use App\Models\ExpenseReport;
use App\Models\ExpenseType;
use App\Models\Requisition;
use App\Services\ExpenseReports\CompareRequisitionBudget;
use App\Services\ExpenseReports\SaveExpense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseReportController extends Controller
{
    /**
     * A report with its expenses, the budget of the requisition against everything reported so far and, when the
     * signed-in user can change it, what the expense dialog needs.
     */
    public function show(ExpenseReport $expenseReport, CompareRequisitionBudget $compareRequisitionBudget): Response
    {
        Gate::authorize('view', $expenseReport);

        $expenseReport->loadExists('coordinatorApprovals');
        $expenseReport->loadMissing('requisition.requester:id,name');

        $requisition = $expenseReport->requisition;
        abort_if($requisition === null, 404);

        $canUpdate = Gate::allows('update', $expenseReport);
        $pendingStage = $expenseReport->currentApprovalStage();

        return Inertia::render('expense-reports/show', [
            'expenseReport' => [
                'id' => $expenseReport->id,
                'sequence' => $expenseReport->sequence,
                'status' => $expenseReport->status->value,
                'status_label' => $expenseReport->status->label(),
                'submitted_at' => $expenseReport->submitted_at?->toIso8601String(),
                'total' => $expenseReport->totalAmount(),
            ],
            'requisition' => [
                'id' => $requisition->id,
                'number' => $requisition->number,
                'requester' => $requisition->requester?->name,
                'starts_on' => $requisition->starts_on->toDateString(),
                'ends_on' => $requisition->ends_on->toDateString(),
            ],
            'expenses' => $expenseReport->expenses()
                ->with('expenseType:id,name')
                ->orderBy('incurred_on')
                ->orderBy('line_number')
                ->get()
                ->map(fn (Expense $expense): array => [
                    'id' => $expense->id,
                    'line_number' => $expense->line_number,
                    'expense_type_id' => $expense->expense_type_id,
                    'expense_type' => $expense->expenseType?->name,
                    'receipt_type' => $expense->receipt_type->value,
                    'receipt_type_label' => $expense->receipt_type->label(),
                    'invoice_number' => $expense->invoice_number,
                    'cfdi_uuid' => $expense->cfdi_uuid,
                    'issuer_rfc' => $expense->issuer_rfc,
                    'vendor_name' => $expense->vendor_name,
                    'incurred_on' => $expense->incurred_on->toDateString(),
                    'subtotal' => $expense->subtotal,
                    'tax_amount' => $expense->tax_amount,
                    'total_amount' => $expense->total_amount,
                    'justification' => $expense->justification,
                    'has_receipt' => $expense->receipt_path !== null,
                    'has_xml' => $expense->xml_path !== null,
                ]),
            'budget' => $compareRequisitionBudget->handle($requisition),
            'pendingApproval' => $pendingStage === null ? null : [
                'value' => $pendingStage->value,
                'label' => $pendingStage->label(),
            ],
            'approvals' => $expenseReport->approvals()
                ->with('approver:id,name')
                ->orderBy('decided_at')
                ->orderBy('id')
                ->get()
                ->map(fn (Approval $approval): array => [
                    'id' => $approval->id,
                    'stage' => $approval->stage->label(),
                    'decision' => $approval->decision->value,
                    'decision_label' => $approval->decision->label(),
                    'approver' => $approval->approver?->name,
                    'comments' => $approval->comments,
                    'decided_at' => $approval->decided_at->toIso8601String(),
                ]),
            'can' => [
                'update' => $canUpdate,
                'delete' => Gate::allows('delete', $expenseReport),
                'decide' => Gate::allows('decide', $expenseReport),
            ],
            'expenseForm' => $canUpdate ? [
                'expenseTypes' => ExpenseType::query()->orderBy('sort_order')->get(['id', 'name']),
                'receiptTypes' => ReceiptType::options(),
            ] : null,
        ]);
    }

    /**
     * Delete a draft with its expenses and files. The expenses go for good, so their invoices can be reported
     * again in another report; the report itself is soft deleted, so its number is not reused.
     */
    public function destroy(ExpenseReport $expenseReport): RedirectResponse
    {
        $requisition = DB::transaction(function () use ($expenseReport): Requisition {
            $report = ExpenseReport::query()
                ->whereKey($expenseReport->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize('delete', $report);
            $requisition = $report->requisition()->firstOrFail();

            $report->expenses()->delete();
            $report->delete();

            return $requisition;
        });

        Storage::disk(SaveExpense::FileDisk)->deleteDirectory("expenses/{$expenseReport->id}");

        Inertia::flash('toast', ['type' => 'success', 'message' => "Se eliminó la comprobación {$expenseReport->sequence}."]);

        return to_route('requisitions.show', $requisition);
    }
}
