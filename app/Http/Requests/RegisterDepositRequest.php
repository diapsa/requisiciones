<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Models\Requisition;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RegisterDepositRequest extends FormRequest
{
    /**
     * Largest proof file accepted, in kilobytes (10 MB, enough for a photo taken with a phone).
     */
    public const int MaxProofKilobytes = 10240;

    /**
     * Only the requester registers the deposit they received (see RequisitionPolicy::registerDeposit).
     */
    public function authorize(): bool
    {
        return $this->user()?->can('registerDeposit', $this->requisition()) ?? false;
    }

    /**
     * A transfer or a card deposit leaves a receipt, so it is required; cash may be handed over without one.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)->only(PaymentMethod::depositMethods())],
            'reference' => ['nullable', 'string', 'max:100'],
            'proof' => [
                Rule::requiredIf(fn (): bool => PaymentMethod::tryFrom($this->string('payment_method')->toString())?->needsProof() ?? true),
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png,webp',
                'max:'.self::MaxProofKilobytes,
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
            'paid_on.required' => 'Escribe la fecha en que recibiste el depósito.',
            'paid_on.date_format' => 'Escribe una fecha válida.',
            'paid_on.before_or_equal' => 'La fecha no puede ser posterior a hoy.',
            'amount.required' => 'Escribe el importe que recibiste.',
            'amount.*' => 'Escribe un importe mayor a cero, con hasta dos decimales.',
            'payment_method.required' => 'Elige cómo lo recibiste.',
            'payment_method.*' => 'Elige una forma de pago de la lista.',
            'reference.max' => 'La referencia no puede tener más de 100 caracteres.',
            'proof.required' => 'Adjunta el comprobante del depósito.',
            'proof.file' => 'No se pudo subir el comprobante. Intenta de nuevo.',
            'proof.uploaded' => 'No se pudo subir el comprobante. Intenta de nuevo.',
            'proof.mimes' => 'El comprobante debe ser PDF o imagen (JPG, PNG o WEBP).',
            'proof.max' => 'El comprobante no puede pesar más de 10 MB.',
        ];
    }

    /**
     * Administrators pass the policy through Gate::before, so the requisition itself has to be authorized.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->requisition()->acceptsDeposits()) {
                    $validator->errors()->add('requisition', 'Solo se registran depósitos de requisiciones autorizadas.');
                }
            },
        ];
    }

    /**
     * The payment data as it is saved; the type and the proof path are set by RegisterDeposit.
     *
     * @return array{paid_on: string, amount: string, payment_method: PaymentMethod, reference: string|null}
     */
    public function depositAttributes(): array
    {
        return [
            'paid_on' => $this->string('paid_on')->toString(),
            'amount' => $this->string('amount')->toString(),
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
