<?php

namespace App\Http\Requests;

use App\Enums\ReceiptType;
use App\Models\Expense;
use App\Models\ExpenseReport;
use App\Models\ExpenseType;
use Brick\Math\BigDecimal;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class SaveExpenseRequest extends FormRequest
{
    /**
     * Largest receipt or XML accepted, in kilobytes (10 MB, enough for a photo taken with a phone).
     */
    public const int MaxFileKilobytes = 10240;

    private ?ExpenseType $expenseType = null;

    /**
     * Only the requester changes their draft report (see ExpenseReportPolicy::update).
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->expenseReport()) ?? false;
    }

    /**
     * CFDI data travels in uppercase, so a UUID or RFC typed in lowercase is still found as a duplicate.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'cfdi_uuid' => $this->filled('cfdi_uuid') ? mb_strtoupper(trim($this->string('cfdi_uuid')->toString())) : null,
            'issuer_rfc' => $this->filled('issuer_rfc') ? mb_strtoupper(trim($this->string('issuer_rfc')->toString())) : null,
            'tax_amount' => $this->filled('tax_amount') ? $this->input('tax_amount') : '0',
        ]);
    }

    /**
     * An invoice is identified by its CFDI UUID and the issuer's RFC; a ticket or a missing receipt needs a reason,
     * and so does an invoice over the cap per person of its expense type, which then asks for how many people it was.
     * The receipt file is required unless there is none, and is kept when editing without uploading a new one.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $receiptType = ReceiptType::tryFrom($this->string('receipt_type')->toString());
        $isInvoice = $receiptType === ReceiptType::CfdiInvoice;
        $hasReceiptOnFile = $this->expense()?->receipt_path !== null;
        $hasCap = $this->expenseType()?->cap_per_person !== null;

        return [
            'expense_type_id' => ['required', 'integer', Rule::exists('expense_types', 'id')],
            'people_count' => [Rule::requiredIf($hasCap), 'nullable', 'integer', 'min:1', 'max:50'],
            'receipt_type' => ['required', Rule::enum(ReceiptType::class)],
            'incurred_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'vendor_name' => ['required', 'string', 'max:200'],
            'total_amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'tax_amount' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'lte:total_amount'],
            'invoice_number' => ['nullable', 'string', 'max:100'],
            'cfdi_uuid' => [
                Rule::requiredIf($isInvoice),
                'nullable',
                'regex:/^[0-9A-F]{8}-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{12}$/',
                Rule::unique('expenses', 'cfdi_uuid')->ignore($this->expense()?->id),
            ],
            'issuer_rfc' => [Rule::requiredIf($isInvoice), 'nullable', 'regex:/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/u'],
            'justification' => [Rule::requiredIf(($receiptType?->needsJustification() ?? false) || $this->exceedsCap()), 'nullable', 'string', 'max:1000'],
            'receipt' => [
                Rule::requiredIf($receiptType !== null && $receiptType !== ReceiptType::NoReceipt && ! $hasReceiptOnFile),
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png,webp',
                'max:'.self::MaxFileKilobytes,
            ],
            'xml' => ['nullable', 'file', 'extensions:xml', 'max:'.self::MaxFileKilobytes],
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
            'expense_type_id.required' => 'Elige el tipo de gasto.',
            'expense_type_id.*' => 'Elige un tipo de gasto de la lista.',
            'people_count.required' => 'Escribe para cuántas personas fue.',
            'people_count.*' => 'Escribe un número de personas entre 1 y 50.',
            'receipt_type.required' => 'Elige qué comprobante tienes.',
            'receipt_type.*' => 'Elige un tipo de comprobante de la lista.',
            'incurred_on.required' => 'Escribe la fecha del gasto.',
            'incurred_on.date_format' => 'Escribe una fecha válida.',
            'incurred_on.before_or_equal' => 'La fecha no puede ser posterior a hoy.',
            'vendor_name.required' => 'Escribe el establecimiento.',
            'vendor_name.max' => 'El establecimiento no puede tener más de 200 caracteres.',
            'total_amount.required' => 'Escribe el total.',
            'total_amount.*' => 'Escribe un total mayor a cero, con hasta dos decimales.',
            'tax_amount.lte' => 'El IVA no puede ser mayor que el total.',
            'tax_amount.*' => 'Escribe un IVA de cero o más, con hasta dos decimales.',
            'invoice_number.max' => 'La serie y folio no pueden tener más de 100 caracteres.',
            'cfdi_uuid.required' => 'Escribe el folio fiscal (UUID) de la factura o sube su XML.',
            'cfdi_uuid.regex' => 'El folio fiscal debe tener el formato 6F9619FF-8B86-D011-B42D-00C04FC964FF.',
            'cfdi_uuid.unique' => 'Esta factura ya se comprobó antes.',
            'issuer_rfc.required' => 'Escribe el RFC de quien emitió la factura.',
            'issuer_rfc.regex' => 'El RFC no es válido; revisa que esté bien escrito.',
            'justification.required' => $this->exceedsCap()
                ? 'Pasa del tope de $'.number_format((float) $this->expenseType()?->cap_per_person, 2).' por persona; explica por qué.'
                : 'Explica por qué no hay factura.',
            'justification.max' => 'La justificación no puede tener más de 1000 caracteres.',
            'receipt.required' => 'Adjunta la foto o el PDF del comprobante.',
            'receipt.mimes' => 'El comprobante debe ser PDF o imagen (JPG, PNG o WEBP).',
            'receipt.max' => 'El comprobante no puede pesar más de 10 MB.',
            'receipt.*' => 'No se pudo subir el comprobante. Intenta de nuevo.',
            'xml.extensions' => 'El XML de la factura debe ser un archivo .xml.',
            'xml.max' => 'El XML no puede pesar más de 10 MB.',
            'xml.*' => 'No se pudo subir el XML. Intenta de nuevo.',
        ];
    }

    /**
     * The expense data as it is saved; the subtotal and the file paths are set by SaveExpense.
     * Invoice fields are dropped for a ticket, the justification for an invoice within the cap, and the people
     * for an expense type without a cap.
     *
     * @return array{expense_type_id: int, people_count: int|null, receipt_type: ReceiptType, incurred_on: string, vendor_name: string, total_amount: string, tax_amount: string, invoice_number: string|null, cfdi_uuid: string|null, issuer_rfc: string|null, justification: string|null}
     */
    public function expenseAttributes(): array
    {
        $receiptType = $this->enum('receipt_type', ReceiptType::class) ?? ReceiptType::NoReceipt;
        $isInvoice = $receiptType === ReceiptType::CfdiInvoice;

        return [
            'expense_type_id' => $this->integer('expense_type_id'),
            'people_count' => $this->expenseType()?->cap_per_person !== null ? $this->integer('people_count') : null,
            'receipt_type' => $receiptType,
            'incurred_on' => $this->string('incurred_on')->toString(),
            'vendor_name' => $this->string('vendor_name')->trim()->toString(),
            'total_amount' => $this->string('total_amount')->toString(),
            'tax_amount' => $this->string('tax_amount')->toString(),
            'invoice_number' => $isInvoice && $this->filled('invoice_number') ? $this->string('invoice_number')->trim()->toString() : null,
            'cfdi_uuid' => $isInvoice ? $this->string('cfdi_uuid')->toString() : null,
            'issuer_rfc' => $isInvoice ? $this->string('issuer_rfc')->toString() : null,
            'justification' => ($receiptType->needsJustification() || $this->exceedsCap()) && $this->filled('justification') ? $this->string('justification')->trim()->toString() : null,
        ];
    }

    public function receipt(): ?UploadedFile
    {
        $receipt = $this->file('receipt');

        return $receipt instanceof UploadedFile ? $receipt : null;
    }

    public function xml(): ?UploadedFile
    {
        $xml = $this->file('xml');

        return $xml instanceof UploadedFile && $this->enum('receipt_type', ReceiptType::class) === ReceiptType::CfdiInvoice ? $xml : null;
    }

    /**
     * Whether an invoice goes over the cap per person of its expense type
     * (docs/reglas-de-negocio.md#topes-por-comida). A ticket already needs a reason anyway.
     */
    private function exceedsCap(): bool
    {
        $cap = $this->expenseType()?->cap_per_person;
        $total = $this->string('total_amount')->toString();
        $people = $this->integer('people_count');

        if ($cap === null || $this->enum('receipt_type', ReceiptType::class) !== ReceiptType::CfdiInvoice
            || ! is_numeric($total) || $people < 1) {
            return false;
        }

        return BigDecimal::of($total)->isGreaterThan(BigDecimal::of($cap)->multipliedBy($people));
    }

    /**
     * The expense type the expense is for, looked up once.
     */
    private function expenseType(): ?ExpenseType
    {
        return $this->expenseType ??= ExpenseType::query()->find($this->integer('expense_type_id'));
    }

    /**
     * The report bound to the {expenseReport} route parameter.
     */
    private function expenseReport(): ExpenseReport
    {
        /** @var ExpenseReport */
        return $this->route('expenseReport');
    }

    /**
     * The expense being changed, or null when adding one.
     */
    private function expense(): ?Expense
    {
        $expense = $this->route('expense');

        return $expense instanceof Expense ? $expense : null;
    }
}
