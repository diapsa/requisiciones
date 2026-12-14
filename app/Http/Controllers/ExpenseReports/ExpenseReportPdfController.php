<?php

namespace App\Http\Controllers\ExpenseReports;

use App\Enums\DocumentType;
use App\Http\Controllers\Controller;
use App\Models\ExpenseReport;
use App\Models\User;
use App\Services\Documents\RequestDocumentPdf;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ExpenseReportPdfController extends Controller
{
    /**
     * Queue the PDF of the expense report for whoever can see it.
     */
    public function store(ExpenseReport $expenseReport, #[CurrentUser] User $user, RequestDocumentPdf $requestDocumentPdf): JsonResponse
    {
        Gate::authorize('view', $expenseReport);

        $export = $requestDocumentPdf->handle($user, DocumentType::ExpenseReport, $expenseReport);

        return response()->json(['id' => $export->id], 202);
    }
}
