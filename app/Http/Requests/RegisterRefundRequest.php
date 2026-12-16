<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Models\Requisition;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class RegisterRefundRequest extends FormRequest
{
    /**
     * Only the requester registers what they returned (see RequisitionPolicy::registerRefund).
     */
    public function authorize(): bool
    {
        return $this->user()?->can('registerRefund', $this->requisition()) ?? false;
    }

    /**
     * The amount is not asked for: it is the whole pending balance (docs/reglas-de-negocio.md#saldo-y-cierre).
     * Cash is handed over in person, so it is the only one without a required proof.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $method = $this->enum('payment_method', PaymentMethod::class);

        return [
            'expected_balance' => ['required', 'numeric', 'decimal:0,2'],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)->only(PaymentMethod::depositMethods())],
            'reference' => ['nullable', 'string', 'max:100'],
            'proof' => [
                'nullable',
                Rule::requiredIf($method?->needsProof() === true),
                'file',
                'mimes:pdf,jpg,jpeg,png,webp',
                'max:'.RegisterDepositRequest::MaxProofKilobytes,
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
            'expected_balance.*' => 'No se pudo leer el saldo. Actualiza la página e intenta de nuevo.',
            'paid_on.required' => 'Escribe la fecha en que regresaste el dinero.',
            'paid_on.date_format' => 'Escribe una fecha válida.',
            'paid_on.before_or_equal' => 'La fecha no puede ser posterior a hoy.',
            'payment_method.required' => 'Elige cómo lo regresaste.',
            'payment_method.*' => 'Elige una forma de pago de la lista.',
            'reference.max' => 'La referencia no puede tener más de 100 caracteres.',
            'proof.required' => 'Adjunta el comprobante de la devolución.',
            'proof.file' => 'No se pudo subir el comprobante. Intenta de nuevo.',
            'proof.uploaded' => 'No se pudo subir el comprobante. Intenta de nuevo.',
            'proof.mimes' => 'El comprobante debe ser PDF o imagen (JPG, PNG o WEBP).',
            'proof.max' => 'El comprobante no puede pesar más de 10 MB.',
        ];
    }

    /**
     * The refund data as it is saved; the type, the amount and the proof path are set by RegisterRefund.
     *
     * @return array{expected_balance: string, paid_on: string, payment_method: PaymentMethod, reference: string|null}
     */
    public function refundAttributes(): array
    {
        return [
            'expected_balance' => $this->string('expected_balance')->toString(),
            'paid_on' => $this->string('paid_on')->toString(),
            'payment_method' => $this->enum('payment_method', PaymentMethod::class) ?? PaymentMethod::Transfer,
            'reference' => $this->filled('reference') ? $this->string('reference')->trim()->toString() : null,
        ];
    }

    public function proof(): ?UploadedFile
    {
        $proof = $this->file('proof');

        return $proof instanceof UploadedFile ? $proof : null;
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
