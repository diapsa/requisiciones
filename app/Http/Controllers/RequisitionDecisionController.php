<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalDecision;
use App\Http\Requests\DecideRequisitionRequest;
use App\Models\Requisition;
use App\Models\User;
use App\Services\Requisitions\DecideRequisition;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class RequisitionDecisionController extends Controller
{
    /**
     * Authorize, return or reject a sent requisition. DecideRequisitionRequest checks whose turn it is.
     */
    public function store(DecideRequisitionRequest $request, Requisition $requisition, #[CurrentUser] User $user, DecideRequisition $decideRequisition): RedirectResponse
    {
        $decision = $request->decision();
        $decideRequisition->handle($requisition, $user, $decision, $request->comments());

        $message = match ($decision) {
            ApprovalDecision::Returned => "Devolviste {$requisition->number} al solicitante para corregirla.",
            ApprovalDecision::Rejected => "Rechazaste {$requisition->number}.",
            default => "Autorizaste {$requisition->number}.",
        };

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('authorizations.index');
    }
}
