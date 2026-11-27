<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterDepositRequest;
use App\Models\Requisition;
use App\Models\User;
use App\Services\Requisitions\RegisterDeposit;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Number;
use Inertia\Inertia;

class RequisitionDepositController extends Controller
{
    /**
     * Register a deposit the requester received. RegisterDepositRequest checks the policy and the proof.
     */
    public function store(RegisterDepositRequest $request, Requisition $requisition, #[CurrentUser] User $user, RegisterDeposit $registerDeposit): RedirectResponse
    {
        $payment = $registerDeposit->handle($requisition, $user, $request->depositAttributes(), $request->proof());

        $amount = Number::currency((float) $payment->amount, 'MXN', 'es_MX');
        Inertia::flash('toast', ['type' => 'success', 'message' => "Registraste el depósito de {$amount} en {$requisition->number}."]);

        return to_route('requisitions.show', $requisition);
    }
}
