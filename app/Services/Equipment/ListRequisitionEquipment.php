<?php

namespace App\Services\Equipment;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentLoanStatus;
use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\EquipmentLoanItem;
use App\Models\Requisition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * The equipment of a requisition, as its page shows it (docs/reglas-de-negocio.md#equipos).
 */
class ListRequisitionEquipment
{
    /**
     * The equipment the trip asks for, with what left, how it came back and what the signed-in user can do.
     *
     * @return array<int, array<string, mixed>>
     */
    public function loans(Requisition $requisition): array
    {
        return $requisition->equipmentLoans()
            ->with(['equipment' => ['businessUnit:id,name', 'openLoan', 'items.businessUnit:id,name'], 'items', 'handedOutBy:id,name', 'receivedBy:id,name'])
            ->orderBy('id')
            ->get()
            ->map(function (EquipmentLoan $loan) use ($requisition): array {
                $loan->setRelation('requisition', $requisition);
                $equipment = $loan->equipment;
                $status = $loan->status();
                $canMove = Gate::allows('move', $loan);

                return [
                    'id' => $loan->id,
                    'equipment' => [
                        'id' => $loan->equipment_id,
                        'name' => $equipment?->name,
                        'description' => $equipment?->description,
                        'serial_number' => $equipment?->serial_number,
                        'city' => $equipment?->businessUnit?->name,
                        'place' => $equipment?->place->label(),
                        'condition' => $equipment?->condition->value,
                        'is_available' => $equipment?->status() === EquipmentStatus::Available,
                    ],
                    'status' => $status->value,
                    'status_label' => $status->label(),
                    'handed_out_at' => $loan->handed_out_at?->toIso8601String(),
                    'handed_out_by' => $loan->handedOutBy?->name,
                    'departure_condition' => $loan->departure_condition?->value,
                    'departure_condition_label' => $loan->departure_condition?->label(),
                    'confirmed_at' => $loan->confirmed_at?->toIso8601String(),
                    'confirmation_notes' => $loan->confirmation_notes,
                    'returned_at' => $loan->returned_at?->toIso8601String(),
                    'received_by' => $loan->receivedBy?->name,
                    'return_condition' => $loan->return_condition?->value,
                    'return_condition_label' => $loan->return_condition?->label(),
                    'return_notes' => $loan->return_notes,
                    'can_hand_out' => $canMove && $status === EquipmentLoanStatus::Requested && $requisition->acceptsDeposits(),
                    'can_confirm' => $status === EquipmentLoanStatus::Out && $loan->confirmed_at === null && Gate::allows('confirm', $loan),
                    'can_receive' => $canMove && $status === EquipmentLoanStatus::Out,
                    'catalog_items' => $status === EquipmentLoanStatus::Requested
                        ? $this->catalogItems($equipment)
                        : [],
                    'items' => $loan->items->sortBy('id')->values()->map(fn (EquipmentLoanItem $item): array => [
                        'id' => $item->id,
                        'name' => $item->name,
                        'quantity' => $item->quantity,
                        'condition_out' => $item->condition_out->value,
                        'condition_out_label' => $item->condition_out->label(),
                        'was_received' => $item->was_received,
                        'condition_in' => $item->condition_in?->value,
                        'condition_in_label' => $item->condition_in?->label(),
                        'comment' => $item->comment,
                    ])->all(),
                ];
            })
            ->all();
    }

    /**
     * The equipment to choose from: what can be taken and what the requisition already asks for. Each one says which
     * other trips have it out, or asked for it on the same days.
     *
     * @return array<int, array<string, mixed>>
     */
    public function options(Requisition $requisition): array
    {
        return Equipment::query()
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $usable) => $usable->where('is_active', true)->whereNotIn('condition', EquipmentCondition::unusable()))
                ->orWhereIn('id', $requisition->equipmentLoans()->select('equipment_id')))
            ->with(['businessUnit:id,name', 'loans.requisition.requester:id,name'])
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(fn (Equipment $equipment): array => [
                ...$equipment->only(['id', 'name', 'description', 'serial_number']),
                'city' => $equipment->businessUnit?->name,
                'conflicts' => $equipment->loans
                    ->filter(fn (EquipmentLoan $loan): bool => $this->isConflict($loan, $requisition))
                    ->map(fn (EquipmentLoan $loan): array => [
                        'number' => $loan->requisition?->number,
                        'requester' => $loan->requisition?->requester?->name,
                        'starts_on' => $loan->requisition?->starts_on->toDateString(),
                        'ends_on' => $loan->requisition?->ends_on->toDateString(),
                        'is_out' => $loan->status() === EquipmentLoanStatus::Out,
                    ])
                    ->values()
                    ->all(),
            ])
            ->all();
    }

    /**
     * The articles an equipment can leave with.
     *
     * @return array<int, array<string, mixed>>
     */
    private function catalogItems(?Equipment $equipment): array
    {
        return $equipment === null ? [] : $equipment->items
            ->sortBy('id')
            ->values()
            ->map(fn (EquipmentItem $item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'quantity' => $item->quantity,
                'city' => $item->businessUnit?->name,
                'place' => $item->place->label(),
                'condition' => $item->condition->value,
            ])
            ->all();
    }

    /**
     * Another trip that has the equipment out, or that asked for it on some of the same days.
     */
    private function isConflict(EquipmentLoan $loan, Requisition $requisition): bool
    {
        $other = $loan->requisition;

        if ($other === null || $other->id === $requisition->id || $loan->status() === EquipmentLoanStatus::Returned) {
            return false;
        }

        return $loan->status() === EquipmentLoanStatus::Out
            || ($other->acceptsEquipment()
                && $other->starts_on->lessThanOrEqualTo($requisition->ends_on)
                && $other->ends_on->greaterThanOrEqualTo($requisition->starts_on));
    }
}
