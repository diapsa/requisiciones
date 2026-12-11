<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportPeriodRequest;
use App\Services\Reports\ProjectSpendingExcel;
use App\Services\Reports\ProjectSpendingReport;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProjectSpendingController extends Controller
{
    /**
     * What each project cost in the period: authorized, deposited and spent, and the same by expense type.
     */
    public function index(ReportPeriodRequest $request, ProjectSpendingReport $report): Response
    {
        [$from, $to] = $request->period();

        return Inertia::render('reports/project-spending', [
            ...$report->handle($from, $to),
            'filters' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
        ]);
    }

    /**
     * The same report in Excel: one sheet by project and another by project and expense type.
     */
    public function export(ReportPeriodRequest $request, ProjectSpendingExcel $excel): BinaryFileResponse
    {
        [$from, $to] = $request->period();

        return Excel::download($excel->build($from, $to), "gasto-por-proyecto-{$from->toDateString()}-a-{$to->toDateString()}.xlsx");
    }
}
