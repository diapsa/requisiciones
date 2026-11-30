<?php

namespace App\Http\Requests;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideExpenseReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAny([
            'approve team expense reports',
            'review expense reports',
        ]) ?? false;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'stage' => ['required', Rule::enum(ApprovalStage::class)->only([
                ApprovalStage::Coordinator,
                ApprovalStage::Manager,
            ])],
            'decision' => ['required', Rule::enum(ApprovalDecision::class)->only([
                ApprovalDecision::Approved,
                ApprovalDecision::Rejected,
            ])],
            'comments' => ['required_if:decision,rejected', 'nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'stage.required' => 'Actualiza la página para conocer la etapa de revisión.',
            'stage.enum' => 'La etapa de revisión no es válida.',
            'decision.required' => 'Elige autorizar o rechazar la comprobación.',
            'decision.enum' => 'Elige autorizar o rechazar la comprobación.',
            'comments.required_if' => 'Escribe el motivo del rechazo.',
            'comments.max' => 'El comentario no puede superar los 1000 caracteres.',
        ];
    }

    public function expectedStage(): ApprovalStage
    {
        return ApprovalStage::from($this->string('stage')->toString());
    }

    public function decision(): ApprovalDecision
    {
        return ApprovalDecision::from($this->string('decision')->toString());
    }

    public function comments(): ?string
    {
        return $this->filled('comments')
            ? $this->string('comments')->trim()->toString()
            : null;
    }
}
