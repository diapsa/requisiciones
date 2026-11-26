<?php

namespace App\Http\Requests;

use App\Models\Requisition;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SubmitRequisitionRequest extends FormRequest
{
    /**
     * Only the requester sends their own draft (see RequisitionPolicy::update).
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->requisition()) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'terms' => ['accepted'],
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
            'terms.accepted' => 'Acepta las políticas para enviar la requisición.',
        ];
    }

    /**
     * A requisition needs something to authorize and someone to give the first authorization.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $requisition = $this->requisition();

                if (! $requisition->items()->exists()) {
                    $validator->errors()->add('requisition', 'Agrega al menos una partida antes de enviarla.');
                }

                if ($requisition->requester?->coordinator_id === null) {
                    $validator->errors()->add('requisition', 'El solicitante no tiene coordinador. Pídele al administrador que se lo asigne en Usuarios.');
                }
            },
        ];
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
