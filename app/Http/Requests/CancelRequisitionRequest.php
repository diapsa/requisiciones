<?php

namespace App\Http\Requests;

use App\Models\Requisition;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CancelRequisitionRequest extends FormRequest
{
    /**
     * See RequisitionPolicy::cancel.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('cancel', $this->requisition()) ?? false;
    }

    /**
     * Whoever cancels says why, so the requester and whoever authorizes know.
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
            'reason.required' => 'Escribe por qué se cancela.',
            'reason.max' => 'El motivo no puede tener más de 500 caracteres.',
        ];
    }

    /**
     * Administrators pass the policy through Gate::before, so the requisition itself has to accept it.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->requisition()->acceptsCancellation()) {
                    $validator->errors()->add('reason', 'Esta requisición ya no se puede cancelar.');
                }
            },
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
