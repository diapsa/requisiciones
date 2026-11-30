<?php

namespace App\Http\Requests;

use App\Enums\ApprovalDecision;
use App\Models\Requisition;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DecideRequisitionRequest extends FormRequest
{
    /**
     * Only whoever's turn it is decides (see RequisitionPolicy::decide).
     */
    public function authorize(): bool
    {
        return $this->user()?->can('decide', $this->requisition()) ?? false;
    }

    /**
     * Rejecting or returning needs a reason, so the requester knows what to fix.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in([
                ApprovalDecision::Approved->value,
                ApprovalDecision::Rejected->value,
                ApprovalDecision::Returned->value,
            ])],
            'comments' => [
                Rule::requiredIf(fn (): bool => $this->input('decision') !== ApprovalDecision::Approved->value),
                'nullable',
                'string',
                'max:1000',
            ],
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
            'decision.required' => 'Elige qué hacer con la requisición.',
            'decision.in' => 'Elige autorizar, devolver o rechazar.',
            'comments.required' => 'Explica el motivo para que el solicitante sepa qué hacer.',
            'comments.max' => 'El comentario no puede tener más de 1000 caracteres.',
        ];
    }

    /**
     * Administrators pass the policy through Gate::before, so the requisition itself has to be waiting.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->requisition()->currentApprovalStage() === null) {
                    $validator->errors()->add('decision', 'Esta requisición no está esperando una autorización.');
                }
            },
        ];
    }

    public function decision(): ApprovalDecision
    {
        return ApprovalDecision::from($this->string('decision')->toString());
    }

    public function comments(): ?string
    {
        return $this->filled('comments') ? $this->string('comments')->trim()->toString() : null;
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
