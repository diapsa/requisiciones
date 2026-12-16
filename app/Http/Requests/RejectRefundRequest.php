<?php

namespace App\Http\Requests;

use App\Models\Requisition;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RejectRefundRequest extends FormRequest
{
    /**
     * Whoever closes the balance checks the refund (see RequisitionPolicy::closeSettlement).
     */
    public function authorize(): bool
    {
        return $this->user()?->can('closeSettlement', $this->requisition()) ?? false;
    }

    /**
     * The requester needs to know what to correct.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:500'],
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
            'reason.required' => 'Escribe por qué se rechaza.',
            'reason.max' => 'El motivo no puede tener más de 500 caracteres.',
        ];
    }

    public function reason(): string
    {
        return $this->string('reason')->trim()->toString();
    }

    /**
     * The requisition bound to the {requisition} route parameter.
     */
    private function requisition(): Requisition
    {
        /** @var Requisition */
        return $this->route('requisition');
    }
}
