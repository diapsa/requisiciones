<?php

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SignatureUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'signature' => ['required', 'file', 'mimes:png,jpg,jpeg', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'signature.required' => 'Elige la imagen de tu firma.',
            'signature.mimes' => 'La firma debe ser una imagen PNG o JPG.',
            'signature.max' => 'La firma no puede pesar más de 2 MB.',
            'signature.*' => 'No se pudo subir la firma. Intenta de nuevo.',
        ];
    }
}
