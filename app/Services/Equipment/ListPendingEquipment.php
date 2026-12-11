<?php

namespace App\Services\Equipment;

use App\Enums\EquipmentCondition;
use App\Models\Equipment;
use App\Models\EquipmentEvent;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\EquipmentLoanItem;
use Illuminate\Database\Eloquent\Builder;

/**
 * What whoever looks after the equipment has to solve (docs/reglas-de-negocio.md#equipos).
 */
class ListPendingEquipment
{
    /**
     * @return array{
     *     toReplace: list<array<string, mixed>>,
     *     overdue: list<array<string, mixed>>,
     *     unconfirmed: list<array<string, mixed>>,
     *     toReview: list<array<string, mixed>>,
     * }
     */
    public function handle(): array
    {
        return [
            'toReplace' => [...$this->brokenEquipment(), ...$this->brokenArticles()],
            'overdue' => $this->overdue(),
            'unconfirmed' => $this->unconfirmed(),
            'toReview' => $this->toReview(),
        ];
    }

    /**
     * The equipment in use that is in poor condition or missing.
     *
     * @return list<array<string, mixed>>
     */
    private function brokenEquipment(): array
    {
        return array_values(Equipment::query()
            ->where('is_active', true)
            ->whereIn('condition', EquipmentCondition::unusable())
            ->with(['lastConditionEvent.user:id,name', 'lastLoan.requisition.requester:id,name'])
            ->orderBy('name')
            ->get()
            ->map(fn (Equipment $equipment): array => [
                'equipment_id' => $equipment->id,
                'equipment' => $equipment->name,
                'item' => null,
                'condition' => $equipment->condition->value,
                'condition_label' => $equipment->condition->label(),
                'report' => $this->report($equipment->lastConditionEvent),
                'last_trip' => $this->trip($equipment->lastLoan),
            ])
            ->all());
    }

    /**
     * The articles of the equipment in use that are in poor condition or missing.
     *
     * @return list<array<string, mixed>>
     */
    private function brokenArticles(): array
    {
        return array_values(EquipmentItem::query()
            ->whereIn('condition', EquipmentCondition::unusable())
            ->whereHas('equipment', fn (Builder $equipment) => $equipment->where('is_active', true))
            ->with(['equipment:id,name', 'lastConditionEvent.user:id,name', 'lastLoanItem.loan.requisition.requester:id,name'])
            ->get()
            ->sortBy(['equipment.name', 'name'])
            ->map(fn (EquipmentItem $item): array => [
                'equipment_id' => $item->equipment_id,
                'equipment' => $item->equipment?->name,
                'item' => $item->only(['id', 'name', 'quantity', 'serial_number']),
                'condition' => $item->condition->value,
                'condition_label' => $item->condition->label(),
                'report' => $this->report($item->lastConditionEvent),
                'last_trip' => $this->trip($item->lastLoanItem?->loan, $item->lastLoanItem),
            ])
            ->all());
    }

    /**
     * The equipment that should already be back, the oldest return first.
     *
     * @return list<array<string, mixed>>
     */
    private function overdue(): array
    {
        return array_values(EquipmentLoan::query()
            ->out()
            ->whereHas('requisition', fn (Builder $requisitions) => $requisitions->whereDate('ends_on', '<', today()))
            ->with(['equipment:id,name', 'requisition.requester:id,name'])
            ->get()
            ->sortBy('requisition.ends_on')
            ->map($this->loan(...))
            ->all());
    }

    /**
     * The equipment out on a trip whose requester has not confirmed it, or says they were not given something.
     *
     * @return list<array<string, mixed>>
     */
    private function unconfirmed(): array
    {
        return array_values(EquipmentLoan::query()
            ->out()
            ->where(fn (Builder $loans) => $loans
                ->whereNull('confirmed_at')
                ->orWhereHas('items', fn (Builder $items) => $items->where('was_received', false)))
            ->with(['equipment:id,name', 'requisition.requester:id,name', 'handedOutBy:id,name', 'items'])
            ->orderBy('handed_out_at')
            ->get()
            ->map(fn (EquipmentLoan $loan): array => [
                ...$this->loan($loan),
                'handed_out_by' => $loan->handedOutBy?->name,
                'handed_out_at' => $loan->handed_out_at?->toIso8601String(),
                'is_confirmed' => $loan->confirmed_at !== null,
                'notes' => $loan->confirmation_notes,
                'not_received' => $loan->items->where('was_received', false)->pluck('name')->all(),
            ])
            ->all());
    }

    /**
     * The equipment nobody has looked for in a while, the longest first.
     *
     * @return list<array<string, mixed>>
     */
    private function toReview(): array
    {
        return array_values(Equipment::query()
            ->dueForReview()
            ->with('businessUnit:id,name')
            ->orderBy('reviewed_at')
            ->orderBy('name')
            ->get()
            ->map(fn (Equipment $equipment): array => [
                'id' => $equipment->id,
                'name' => $equipment->name,
                'city' => $equipment->businessUnit?->name,
                'place' => $equipment->place->label(),
                'reviewed_at' => $equipment->reviewed_at?->toIso8601String(),
            ])
            ->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function loan(EquipmentLoan $loan): array
    {
        return [
            'id' => $loan->id,
            'equipment' => $loan->equipment?->name,
            'requisition_id' => $loan->requisition_id,
            'number' => $loan->requisition?->number,
            'requester' => $loan->requisition?->requester?->name,
            'ends_on' => $loan->requisition?->ends_on->toDateString(),
        ];
    }

    /**
     * Who said it was broken or missing, when and why.
     *
     * @return array<string, mixed>|null
     */
    private function report(?EquipmentEvent $event): ?array
    {
        return $event === null ? null : [
            'user' => $event->user?->name,
            'on' => $event->created_at->toIso8601String(),
            'reason' => $event->reason,
        ];
    }

    /**
     * The last trip it went on, with who had it.
     *
     * @return array<string, mixed>|null
     */
    private function trip(?EquipmentLoan $loan, ?EquipmentLoanItem $item = null): ?array
    {
        return $loan?->requisition === null ? null : [
            'requisition_id' => $loan->requisition_id,
            'number' => $loan->requisition->number,
            'requester' => $loan->requisition->requester?->name,
            'was_received' => $item?->was_received,
        ];
    }
}
