<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Reports\PendingBalancesExcel;
use App\Services\Reports\PendingBalancesReport;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PendingBalancesController extends Controller
{
    /**
     * The money employees received and have not settled yet, as of today.
     */
    public function index(PendingBalancesReport $report): Response
    {
        return Inertia::render('reports/pending-balances', $report->handle());
    }

    /**
     * The same report in Excel.
     */
    public function export(PendingBalancesExcel $excel): BinaryFileResponse
    {
        return Excel::download($excel->build(), 'saldos-pendientes-'.today()->toDateString().'.xlsx');
    }
}
