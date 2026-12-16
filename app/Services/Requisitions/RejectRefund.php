<?php

namespace App\Services\Requisitions;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStage;
use App\Enums\PaymentType;
use App\Models\Payment;
use App\Models\Requisition;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RejectRefund
{
    /**
     * Reject a refund that did not arrive or whose proof is wrong. It stays in the history with its reason, but it no
     * longer counts, so the balance is pending again and the requester registers another one
     * (docs/reglas-de-negocio.md#saldo-y-cierre).
     */
    public function handle(Requisition $requisition, Payment $payment, User $reviewer, string $reason): void
    {
        DB::transaction(function () use ($requisition, $payment, $reviewer, $reason): void {
            $requisition = $requisition->lockForOpenMutation();
            Gate::forUser($reviewer)->authorize('closeSettlement', $requisition);

            if ($payment->type !== PaymentType::Refund || $payment->approvals()->where('decision', ApprovalDecision::Rejected)->exists()) {
                throw ValidationException::withMessages(['reason' => 'Esta devolución ya no se puede rechazar.']);
            }

            $payment->approvals()->create([
                'approver_id' => $reviewer->id,
                'stage' => ApprovalStage::Refund,
                'decision' => ApprovalDecision::Rejected,
                'comments' => $reason,
                'decided_at' => now(),
            ]);
        });
    }
}
