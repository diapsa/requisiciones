<?php

namespace App\Http\Requests;

use App\Enums\EquipmentCondition;
use App\Models\Equipment;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;

/**
 * An equipment leaves for a trip: how it and each of its articles are, and which articles it takes.
 */
class HandOutEquipmentRequest extends ReviewEquipmentRequest
{
    /**
     * See EquipmentLoanPolicy::move.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('move', $this->loan()) ?? false;
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'items.*.taken.*' => 'Este artículo falta: no se puede entregar.',
        ];
    }

    /**
     * The articles it leaves with.
     *
     * @return list<int>
     */
    public function takenItemIds(): array
    {
        /** @var array<int, array{taken?: mixed}> $items */
        $items = $this->validated('items') ?? [];

        return array_keys(array_filter($items, fn (array $item): bool => (bool) ($item['taken'] ?? false)));
    }

    /**
     * @return array<string, array<mixed>>
     */
    protected function itemRules(EquipmentItem $item): array
    {
        return [
            ...parent::itemRules($item),
            "items.{$item->id}.taken" => [
                'nullable',
                'boolean',
                "prohibited_if:items.{$item->id}.condition,".EquipmentCondition::Missing->value,
            ],
        ];
    }

    protected function equipment(): Equipment
    {
        return $this->loan()->equipment()->firstOrFail();
    }

    private function loan(): EquipmentLoan
    {
        /** @var EquipmentLoan */
        return $this->route('equipmentLoan');
    }
}
