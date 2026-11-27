<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveRequisitionItemRequest;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Services\Requisitions\SaveRequisitionItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * The items of a draft. SaveRequisitionItemRequest checks the policy before validating.
 */
class RequisitionItemController extends Controller
{
    /**
     * Add an item to the draft.
     */
    public function store(SaveRequisitionItemRequest $request, Requisition $requisition, SaveRequisitionItem $saveRequisitionItem): RedirectResponse
    {
        $saveRequisitionItem->handle($requisition, new RequisitionItem, $request->itemAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Partida agregada.']);

        return to_route('requisitions.show', $requisition);
    }

    /**
     * Change an item of the draft.
     */
    public function update(SaveRequisitionItemRequest $request, Requisition $requisition, RequisitionItem $item, SaveRequisitionItem $saveRequisitionItem): RedirectResponse
    {
        $saveRequisitionItem->handle($requisition, $item, $request->itemAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Partida actualizada.']);

        return to_route('requisitions.show', $requisition);
    }

    /**
     * Remove an item from the draft and update its total.
     */
    public function destroy(Requisition $requisition, RequisitionItem $item): RedirectResponse
    {
        Gate::authorize('update', $requisition);

        DB::transaction(function () use ($requisition, $item): void {
            $requisition = $requisition->lockForOpenMutation();
            $item->delete();
            $requisition->refreshTotal();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Partida eliminada.']);

        return to_route('requisitions.show', $requisition);
    }
}
