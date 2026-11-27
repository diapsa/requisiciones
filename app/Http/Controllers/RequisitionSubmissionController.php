<?php

namespace App\Http\Controllers;

use App\Actions\Requisitions\SubmitRequisition;
use App\Http\Requests\SubmitRequisitionRequest;
use App\Models\Requisition;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class RequisitionSubmissionController extends Controller
{
    /**
     * Send a draft to authorization. SubmitRequisitionRequest checks the policy, the items and that there is a coordinator.
     */
    public function store(SubmitRequisitionRequest $request, Requisition $requisition, SubmitRequisition $submitRequisition): RedirectResponse
    {
        $submitRequisition->handle($requisition);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Se envió {$requisition->number} a autorización."]);

        return to_route('requisitions.show', $requisition);
    }
}
