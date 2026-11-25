<?php

namespace App\Policies;

use App\Enums\RequisitionStatus;
use App\Models\Requisition;
use App\Models\User;

/**
 * Administrators get every ability through Gate::before in AppServiceProvider.
 */
class RequisitionPolicy
{
    /**
     * The requester, the requester's coordinator and whoever can see every requisition.
     */
    public function view(User $user, Requisition $requisition): bool
    {
        return $requisition->requester_id === $user->id
            || $user->can('view all requisitions')
            || ($user->can('approve team requisitions') && $requisition->requester?->coordinator_id === $user->id);
    }

    /**
     * Only the requester changes a requisition, and only while it is a draft.
     */
    public function update(User $user, Requisition $requisition): bool
    {
        return $requisition->requester_id === $user->id
            && $requisition->status === RequisitionStatus::Draft;
    }

    /**
     * A draft can be deleted by whoever can change it; once sent it has to be cancelled instead.
     */
    public function delete(User $user, Requisition $requisition): bool
    {
        return $this->update($user, $requisition);
    }
}
