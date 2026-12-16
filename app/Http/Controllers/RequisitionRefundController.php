<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRefundRequest;
use App\Models\Requisition;
use App\Models\User;
use App\Services\Requisitions\RegisterRefund;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Number;
use Inertia\Inertia;

class RequisitionRefundController extends Controller
{
    /**
     * Register the leftover the requester returned to DIAPSA. RegisterRefundRequest checks the policy and the proof.
     */
    public function store(RegisterRefundRequest $request, Requisition $requisition, #[CurrentUser] User $user, RegisterRefund $registerRefund): RedirectResponse
    {
        $payment = $registerRefund->handle($requisition, $user, $request->refundAttributes(), $request->proof());

        $amount = Number::currency((float) $payment->amount, 'MXN', 'es_MX');
        Inertia::flash('toast', ['type' => 'success', 'message' => "Registraste la devolución de {$amount} en {$requisition->number}. Falta que el gerente la revise."]);

        return to_route('requisitions.show', $requisition);
    }
}
