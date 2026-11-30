<?php

namespace App\Policies;

use App\Enums\ApprovalStage;
use App\Enums\ExpenseReportStatus;
use App\Models\ExpenseReport;
use App\Models\User;

/**
 * Administrators follow the same ownership, status and stage rules for report mutations.
 */
class ExpenseReportPolicy
{
    /**
     * Whoever can see the requisition it belongs to.
     */
    public function view(User $user, ExpenseReport $expenseReport): bool
    {
        return $expenseReport->requisition !== null && $user->can('view', $expenseReport->requisition);
    }

    /**
     * Only the requester changes their report, and only while it is a draft.
     */
    public function update(User $user, ExpenseReport $expenseReport): bool
    {
        return $expenseReport->requisition?->requester_id === $user->id
            && $expenseReport->status === ExpenseReportStatus::Draft;
    }

    /**
     * A draft can be deleted by whoever can change it.
     */
    public function delete(User $user, ExpenseReport $expenseReport): bool
    {
        return $this->update($user, $expenseReport);
    }

    public function decide(User $user, ExpenseReport $expenseReport): bool
    {
        $requisition = $expenseReport->requisition;

        if (
            $requisition === null
            || $requisition->requester_id === $user->id
            || ! $user->can('view', $requisition)
        ) {
            return false;
        }

        return match ($expenseReport->currentApprovalStage()) {
            ApprovalStage::Coordinator => $user->can('approve team expense reports'),
            ApprovalStage::Manager => $user->can('review expense reports'),
            default => false,
        };
    }
}
