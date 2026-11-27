<?php

namespace App\Http\Controllers\ExpenseReports;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseReport;
use App\Services\ExpenseReports\SaveExpense;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseFileController extends Controller
{
    /**
     * Open the receipt (inline) or download the CFDI XML of an expense, for whoever can see the report.
     * The route binds the expense scoped to the report, so another report's files are not found.
     */
    public function show(ExpenseReport $expenseReport, Expense $expense, string $file): StreamedResponse
    {
        Gate::authorize('view', $expenseReport);

        $path = $file === 'xml' ? $expense->xml_path : $expense->receipt_path;
        $disk = Storage::disk(SaveExpense::FileDisk);

        abort_if($path === null || ! $disk->exists($path), 404);

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $name = ($file === 'xml' ? 'factura' : 'comprobante')."-{$expenseReport->sequence}-{$expense->line_number}.{$extension}";

        return $file === 'xml' ? $disk->download($path, $name) : $disk->response($path, $name);
    }
}
