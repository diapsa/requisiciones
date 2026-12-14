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
use App\Services\Requisitions\ListBookings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * The equipment of a requisition, as its page shows it (docs/reglas-de-negocio.md#equipos).
 */
class ListRequisitionEquipment
{
    public function __construct(private ListBookings $listBookings) {}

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
                        'serial_number' => $item->serial_number,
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
     * The equipment to choose from: what can be taken and what the requisition already asks for, with the other trips
     * that have each one occupied.
     *
     * @return array<int, array<string, mixed>>
     */
    public function options(Requisition $requisition): array
    {
        $bookings = $this->listBookings->ofEquipment($requisition);

        return Equipment::query()
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $usable) => $usable->where('is_active', true)->whereNotIn('condition', EquipmentCondition::unusable()))
                ->orWhereIn('id', $requisition->equipmentLoans()->select('equipment_id')))
            ->with('businessUnit:id,name')
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(fn (Equipment $equipment): array => [
                ...$equipment->only(['id', 'name', 'description', 'serial_number']),
                'city' => $equipment->businessUnit?->name,
                'bookings' => $bookings[$equipment->id] ?? [],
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
                'serial_number' => $item->serial_number,
                'city' => $item->businessUnit?->name,
                'place' => $item->place->label(),
                'condition' => $item->condition->value,
            ])
            ->all();
    }
}
