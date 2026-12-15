<?php

namespace App\Http\Requests;

use App\Enums\EquipmentCondition;
use App\Models\EquipmentLoan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * An equipment comes back: how it and each article that left with it are. Every article is sent.
 */
class ReceiveEquipmentRequest extends FormRequest
{
    /**
     * See EquipmentLoanPolicy::move.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('move', $this->loan()) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'condition' => ['required', Rule::enum(EquipmentCondition::class)],
            'notes' => ['nullable', 'required_if:condition,'.EquipmentCondition::Poor->value.','.EquipmentCondition::Missing->value, 'string', 'max:1000'],
        ];

        foreach ($this->loan()->items()->pluck('id') as $id) {
            $rules["items.{$id}.condition"] = ['required', Rule::enum(EquipmentCondition::class)];
            $rules["items.{$id}.comment"] = [
                'nullable',
                "required_if:items.{$id}.condition,".EquipmentCondition::Poor->value.','.EquipmentCondition::Missing->value,
                'string',
                'max:500',
            ];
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
            'condition.*' => 'Elige cómo regresó el equipo.',
            'notes.required_if' => 'Explica cómo regresó el equipo.',
            'notes.max' => 'Las observaciones no pueden tener más de 1,000 caracteres.',
            'items.*.condition.*' => 'Elige cómo regresó este artículo.',
            'items.*.comment.required_if' => 'Explica qué pasó con este artículo.',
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
     * How each article came back, by the id of the loan item.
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

    private function loan(): EquipmentLoan
    {
        /** @var EquipmentLoan */
        return $this->route('equipmentLoan');
    }
}
