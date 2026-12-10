<?php

namespace App\Http\Requests;

use App\Enums\EquipmentCondition;
use App\Models\VehicleItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * Add or edit an article of a vehicle. The permission is checked by the route.
 */
class SaveVehicleItemRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'serial_number' => ['nullable', 'string', 'max:60'],
            'condition' => ['required', Rule::enum(EquipmentCondition::class)],
            'comments' => ['nullable', 'string', 'max:1000'],
            'reason' => [Rule::requiredIf($this->needsReason()), 'nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Escribe qué artículo es.',
            'name.max' => 'El artículo no puede tener más de 150 caracteres.',
            'quantity.*' => 'Escribe cuántos son, en números enteros.',
            'serial_number.max' => 'El número de serie no puede tener más de 60 caracteres.',
            'condition.*' => 'Elige la condición del artículo.',
            'comments.max' => 'Los comentarios no pueden tener más de 1,000 caracteres.',
            'reason.required' => 'Explica por qué lo cambias.',
            'reason.max' => 'El motivo no puede tener más de 500 caracteres.',
        ];
    }

    /**
     * What is saved as it was written; the reason of the change goes apart.
     *
     * @return array<string, mixed>
     */
    public function item(): array
    {
        return Arr::except($this->validated(), ['reason']);
    }

    /**
     * Why it changes, for its history.
     */
    public function reason(): ?string
    {
        return $this->filled('reason') ? $this->string('reason')->trim()->toString() : null;
    }

    /**
     * Whether a saved article changes its condition or how many there are.
     */
    private function needsReason(): bool
    {
        $item = $this->route('item');

        return $item instanceof VehicleItem
            && ($this->input('condition') !== $item->condition->value || $this->integer('quantity') !== $item->quantity);
    }
}
