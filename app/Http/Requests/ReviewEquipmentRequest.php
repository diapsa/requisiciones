<?php

namespace App\Http\Requests;

use App\Enums\EquipmentCondition;
use App\Models\Equipment;
use App\Models\EquipmentItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\RequiredIf;

/**
 * Someone looked at an equipment: how it and each of its articles are. Every article is sent, and what is newly in
 * poor condition or missing has to be explained. The permission is checked by the route.
 */
class ReviewEquipmentRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $equipment = $this->equipment();
        $rules = [
            'condition' => ['required', Rule::enum(EquipmentCondition::class)],
            'notes' => [$this->explanationRule('condition', $equipment->condition), 'nullable', 'string', 'max:1000'],
        ];

        foreach ($equipment->items as $item) {
            $rules += $this->itemRules($item);
        }

        return $rules;
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'condition.*' => 'Elige cómo está el equipo.',
            'notes.required' => 'Explica qué pasó con el equipo.',
            'notes.max' => 'Las observaciones no pueden tener más de 1,000 caracteres.',
            'items.*.condition.*' => 'Elige cómo está este artículo.',
            'items.*.comment.required' => 'Explica qué pasó con este artículo.',
            'items.*.comment.max' => 'El comentario no puede tener más de 500 caracteres.',
        ];
    }

    public function condition(): EquipmentCondition
    {
        return EquipmentCondition::from($this->string('condition')->toString());
    }

    public function notes(): ?string
    {
        return $this->filled('notes') ? $this->string('notes')->trim()->toString() : null;
    }

    /**
     * How each article is, by its id.
     *
     * @return array<int, array{condition: EquipmentCondition, comment: string|null}>
     */
    public function items(): array
    {
        /** @var array<int, array{condition: string, comment?: string|null}> $items */
        $items = $this->validated('items') ?? [];

        return array_map(fn (array $item): array => [
            'condition' => EquipmentCondition::from($item['condition']),
            'comment' => $item['comment'] ?? null,
        ], $items);
    }

    /**
     * @return array<string, array<mixed>>
     */
    protected function itemRules(EquipmentItem $item): array
    {
        return [
            "items.{$item->id}.condition" => ['required', Rule::enum(EquipmentCondition::class)],
            "items.{$item->id}.comment" => [
                $this->explanationRule("items.{$item->id}.condition", $item->condition),
                'nullable',
                'string',
                'max:500',
            ],
        ];
    }

    protected function equipment(): Equipment
    {
        /** @var Equipment */
        return $this->route('equipment');
    }

    /**
     * Required when it was not in poor condition or missing before.
     */
    private function explanationRule(string $field, EquipmentCondition $saved): RequiredIf
    {
        $found = EquipmentCondition::tryFrom($this->string($field)->toString());

        return Rule::requiredIf($found?->needsExplanation($saved) === true);
    }
}
