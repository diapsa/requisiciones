<?php

namespace App\Http\Controllers;

use App\Http\Requests\CloseRequisitionSettlementRequest;
use App\Models\Requisition;
use App\Models\User;
use App\Services\Requisitions\CloseRequisitionSettlement;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class RequisitionSettlementController extends Controller
{
    public function store(
        CloseRequisitionSettlementRequest $request,
        Requisition $requisition,
        #[CurrentUser] User $actor,
        CloseRequisitionSettlement $closeSettlement,
    ): RedirectResponse {
        $closeSettlement->handle($requisition, $actor, $request->settlementAttributes(), $request->proof());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Se cerró la requisición {$requisition->number}."]);

        return to_route('requisitions.show', $requisition);
    }
}
