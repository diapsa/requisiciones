<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class CloseRequisitionSettlementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('closeSettlement', $this->route('requisition')) ?? false;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $type = $this->enum('type', PaymentType::class);
        $needsMethod = in_array($type, [PaymentType::Refund, PaymentType::Reimbursement], true);
        $method = $this->enum('payment_method', PaymentMethod::class);

        return [
            'expected_balance' => ['required', 'numeric', 'decimal:0,2'],
            'type' => ['nullable', Rule::enum(PaymentType::class)->except(PaymentType::Advance)],
            'paid_on' => ['nullable', 'required_with:type', Rule::prohibitedIf($type === null), 'date_format:Y-m-d', 'before_or_equal:today'],
            'payment_method' => [
                'nullable',
                Rule::requiredIf($needsMethod),
                Rule::prohibitedIf(! $needsMethod),
                Rule::enum(PaymentMethod::class)->only(PaymentMethod::depositMethods()),
            ],
            'reference' => ['nullable', Rule::prohibitedIf($type === null), 'string', 'max:100'],
            'proof' => [
                'nullable',
                Rule::prohibitedIf($type === null),
                Rule::requiredIf($type === PaymentType::PayrollDeduction || ($needsMethod && $method?->needsProof() === true)),
                'file',
                'mimes:pdf,jpg,jpeg,png,webp',
                'max:'.RegisterDepositRequest::MaxProofKilobytes,
            ],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'expected_balance' => 'saldo pendiente',
            'type' => 'tipo de movimiento',
            'paid_on' => 'fecha del movimiento',
            'payment_method' => 'forma de pago',
            'reference' => 'referencia',
            'proof' => 'comprobante',
        ];
    }

    /** @return array{expected_balance: string, type: PaymentType|null, paid_on: string|null, payment_method: PaymentMethod|null, reference: string|null} */
    public function settlementAttributes(): array
    {
        return [
            'expected_balance' => $this->string('expected_balance')->toString(),
            'type' => $this->enum('type', PaymentType::class),
            'paid_on' => $this->filled('paid_on') ? $this->string('paid_on')->toString() : null,
            'payment_method' => $this->enum('payment_method', PaymentMethod::class),
            'reference' => $this->filled('reference') ? $this->string('reference')->toString() : null,
        ];
    }

    public function proof(): ?UploadedFile
    {
        $proof = $this->file('proof');

        return $proof instanceof UploadedFile ? $proof : null;
    }
}
