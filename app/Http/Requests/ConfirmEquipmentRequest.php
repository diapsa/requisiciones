<?php

namespace App\Http\Requests;

use App\Models\EquipmentLoan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Whoever took an equipment says which of its articles they were given. Every article is sent.
 */
class ConfirmEquipmentRequest extends FormRequest
{
    /**
     * See EquipmentLoanPolicy::confirm.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('confirm', $this->loan()) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'notes' => ['nullable', 'string', 'max:1000'],
        ];

        foreach ($this->loan()->items()->pluck('id') as $id) {
            $rules["items.{$id}.received"] = ['required', 'boolean'];
            $rules['notes'][] = "required_if:items.{$id}.received,0";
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
            'notes.required_if' => 'Explica qué no recibiste.',
            'notes.max' => 'Las observaciones no pueden tener más de 1,000 caracteres.',
            'items.*.received.*' => 'Indica si recibiste este artículo.',
        ];
    }

    /**
     * @return array<int, bool>
     */
    public function received(): array
    {
        /** @var array<int, array{received: mixed}> $items */
        $items = $this->validated('items') ?? [];

        return array_map(fn (array $item): bool => (bool) $item['received'], $items);
    }

    public function notes(): ?string
    {
        return $this->filled('notes') ? $this->string('notes')->trim()->toString() : null;
    }

    private function loan(): EquipmentLoan
    {
        /** @var EquipmentLoan */
        return $this->route('equipmentLoan');
    }
}
