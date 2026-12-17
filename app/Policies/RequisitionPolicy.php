<?php

namespace App\Policies;

use App\Enums\ApprovalStage;
use App\Enums\RequisitionStatus;
use App\Enums\Role;
use App\Models\Requisition;
use App\Models\User;

/**
 * Administrators get every ability through Gate::before in AppServiceProvider, except the ones it leaves to these rules.
 */
class RequisitionPolicy
{
    /**
     * The requester and whoever can see every requisition: coordinators and managers, because any of them may authorize it.
     * Whoever was assigned to check one of its vehicles also sees it, to know the trip and fill in the checklist.
     */
    public function view(User $user, Requisition $requisition): bool
    {
        return $requisition->requester_id === $user->id
            || $user->can('view all requisitions')
            || $requisition->vehicleInspections()->where('inspector_id', $user->id)->exists();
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

    /**
     * The requester cancels their own trip; the manager, anyone's (docs/reglas-de-negocio.md#cancelación).
     */
    public function cancel(User $user, Requisition $requisition): bool
    {
        return ($requisition->requester_id === $user->id || $user->can('approve requisitions'))
            && $requisition->acceptsCancellation();
    }

    /**
     * Whoever's turn it is: any coordinator first, then any manager. The role is enough; nobody is assigned to a requester.
     * A coordinator gives the first authorization of their own requisition too; the final one is always someone else's.
     */
    public function decide(User $user, Requisition $requisition): bool
    {
        $stage = $requisition->currentApprovalStage();
        $coordinatorAuthorizesOwn = $stage === ApprovalStage::Coordinator && $user->hasRole(Role::Coordinator);

        if ($requisition->requester_id === $user->id && ! $coordinatorAuthorizesOwn) {
            return false;
        }

        return match ($stage) {
            ApprovalStage::Coordinator => $user->can('approve team requisitions'),
            ApprovalStage::Manager => $user->can('approve requisitions'),
            ApprovalStage::DepositConfirmation, ApprovalStage::Refund, null => false,
        };
    }

    /**
     * The requester registers the deposit they received, because the manager deposits outside the system
     * (docs/reglas-de-negocio.md#autorizaciones-approvals).
     */
    public function registerDeposit(User $user, Requisition $requisition): bool
    {
        return $requisition->requester_id === $user->id
            && $user->can('register deposits')
            && $requisition->acceptsDeposits();
    }

    /**
     * The requester registers the leftover they returned, because they have its receipt. Not even the administrator does
     * it for them: whoever closes the balance registers it then (docs/reglas-de-negocio.md#saldo-y-cierre).
     */
    public function registerRefund(User $user, Requisition $requisition): bool
    {
        return $requisition->requester_id === $user->id
            && $user->can('register deposits');
    }

    /**
     * Whoever looks after the equipment assigns it to the trip, their own included, from the draft until the
     * requisition is finished (docs/reglas-de-negocio.md#equipos).
     */
    public function chooseEquipment(User $user, Requisition $requisition): bool
    {
        return $user->can('manage equipment')
            && $requisition->acceptsEquipment();
    }

    /**
     * The same people check the refund the requester registered and may reject it.
     */
    public function closeSettlement(User $user, Requisition $requisition): bool
    {
        return $requisition->requester_id !== $user->id
            && $this->view($user, $requisition)
            && $user->can('close settlements');
    }

    /**
     * The requester reports their expenses once the requisition is authorized, one report at a time.
     */
    public function createExpenseReport(User $user, Requisition $requisition): bool
    {
        return $requisition->requester_id === $user->id
            && $user->can('create expense reports')
            && $requisition->acceptsExpenseReports()
            && $requisition->draftExpenseReport() === null;
    }
}
