<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Whoever looks after the equipment assigns the one the trip takes.
 */
class ChooseEquipmentRequest extends FormRequest
{
    /**
     * See RequisitionPolicy::chooseEquipment.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('chooseEquipment', $this->route('requisition')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'equipment' => ['nullable', 'array'],
            'equipment.*' => ['integer', 'distinct', 'exists:equipment,id'],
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
            'equipment' => 'Elige equipos de la lista.',
            'equipment.*' => 'Elige equipos de la lista.',
        ];
    }

    /**
     * @return list<int>
     */
    public function equipmentIds(): array
    {
        return array_values(array_map(intval(...), $this->array('equipment')));
    }
}
