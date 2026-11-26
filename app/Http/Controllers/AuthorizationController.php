<?php

namespace App\Http\Controllers;

use App\Models\Requisition;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AuthorizationController extends Controller
{
    /**
     * The sent requisitions waiting for the signed-in user's decision, oldest first, so none is left behind.
     */
    public function index(#[CurrentUser] User $user): Response
    {
        abort_unless(Gate::any(['approve team requisitions', 'approve requisitions']), 403);

        return Inertia::render('authorizations/index', [
            'requisitions' => Requisition::query()
                ->awaitingDecisionBy($user)
                ->with(['requester:id,name', 'project:id,code,name'])
                ->orderBy('submitted_at')
                ->get()
                ->map(fn (Requisition $requisition): array => [
                    'id' => $requisition->id,
                    'number' => $requisition->number,
                    'requester' => $requisition->requester?->name,
                    'project' => $requisition->project?->only(['code', 'name']),
                    'service_description' => $requisition->service_description,
                    'starts_on' => $requisition->starts_on->toDateString(),
                    'ends_on' => $requisition->ends_on->toDateString(),
                    'submitted_at' => $requisition->submitted_at?->toIso8601String(),
                    'stage' => $requisition->currentApprovalStage()?->label(),
                    'total' => $requisition->approved_amount,
                ]),
        ]);
    }
}
