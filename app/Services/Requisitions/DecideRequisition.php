<?php

namespace App\Services\Requisitions;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStage;
use App\Enums\RequisitionStatus;
use App\Models\Requisition;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;

class DecideRequisition
{
    /**
     * Record the decision of whoever's turn it is and move the requisition on
     * (docs/reglas-de-negocio.md#autorizaciones-approvals):
     * - The coordinator approves: it waits for the manager.
     * - The manager approves: it is authorized and its total stays fixed.
     * - Anyone rejects: it is rejected.
     * - Anyone returns it: it goes back to draft so the requester can correct it and send it again.
     */
    public function handle(Requisition $requisition, User $approver, ApprovalDecision $decision, ?string $comments): Requisition
    {
        return DB::transaction(function () use ($requisition, $approver, $decision, $comments): Requisition {
            $requisition = $requisition->lockForOpenMutation();
            $stage = $requisition->currentApprovalStage()
                ?? throw new LogicException("Requisition {$requisition->number} is not waiting for a decision.");

            $requisition->approvals()->create([
                'approver_id' => $approver->id,
                'stage' => $stage,
                'decision' => $decision,
                'comments' => $comments,
                'decided_at' => now(),
            ]);

            $status = match ($decision) {
                ApprovalDecision::Approved => $stage === ApprovalStage::Manager ? RequisitionStatus::Approved : RequisitionStatus::Submitted,
                ApprovalDecision::Rejected => RequisitionStatus::Rejected,
                ApprovalDecision::Returned => RequisitionStatus::Draft,
                ApprovalDecision::Confirmed, ApprovalDecision::Registered => throw new LogicException('Deposit confirmations and refunds are not authorization decisions.'),
            };

            $requisition->update(['status' => $status]);

            return $requisition;
        });
    }
}
