<?php

namespace App\Http\Controllers;

use App\Http\Requests\RejectRefundRequest;
use App\Models\Payment;
use App\Models\Requisition;
use App\Models\User;
use App\Services\Requisitions\RejectRefund;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class RefundRejectionController extends Controller
{
    /**
     * Reject a refund the requester registered, with the reason, so they register it again.
     * The route binds the payment scoped to the requisition.
     */
    public function store(RejectRefundRequest $request, Requisition $requisition, Payment $payment, #[CurrentUser] User $user, RejectRefund $rejectRefund): RedirectResponse
    {
        $rejectRefund->handle($requisition, $payment, $user, $request->reason());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Rechazaste la devolución de {$requisition->number}. El solicitante verá el motivo."]);

        return to_route('requisitions.show', $requisition);
    }
}
