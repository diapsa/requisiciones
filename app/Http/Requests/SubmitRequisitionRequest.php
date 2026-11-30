<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\Requisition;
use App\Models\User;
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
     * A requisition needs something to authorize and someone to give the first authorization: any coordinator
     * other than the requester.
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

                if (! User::role(Role::Coordinator)->whereKeyNot($requisition->requester_id)->exists()) {
                    $validator->errors()->add('requisition', 'No hay ningún coordinador que pueda autorizarla. Pídele al administrador que le dé ese rol a alguien en Usuarios.');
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
