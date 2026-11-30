<?php

namespace App\Http\Requests;

use App\Models\Requisition;

class UpdateRequisitionRequest extends StoreRequisitionRequest
{
    /**
     * Only the requester edits a draft (see RequisitionPolicy::update). Checked before validating.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->requisition()) ?? false;
    }

    /**
     * The deposit goes to the requester's account, even when an administrator edits the draft.
     */
    protected function requesterId(): ?int
    {
        return $this->requisition()->requester_id;
    }

    /**
     * The requisition bound to the {requisition} route parameter.
     */
    private function requisition(): Requisition
    {
        /** @var Requisition */
        return $this->route('requisition');
    }
}
