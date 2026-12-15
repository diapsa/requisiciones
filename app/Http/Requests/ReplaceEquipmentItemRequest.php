<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A new piece takes the place of an article that broke or got lost. The permission is checked by the route.
 */
class ReplaceEquipmentItemRequest extends RetireEquipmentItemRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'serial_number' => ['nullable', 'string', 'max:60'],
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
            ...parent::messages(),
            'serial_number.max' => 'El número de serie no puede tener más de 60 caracteres.',
        ];
    }
}
