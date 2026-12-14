<?php

namespace App\Models;

use App\Enums\ReceiptType;
use Carbon\CarbonImmutable;
use Database\Factories\ExpenseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $line_number
 * @property int|null $people_count only for expense types with a cap per person
 * @property ReceiptType $receipt_type
 * @property string|null $invoice_number
 * @property string|null $cfdi_uuid
 * @property string|null $issuer_rfc
 * @property string $vendor_name
 * @property CarbonImmutable $incurred_on
 * @property string $subtotal
 * @property string $tax_amount
 * @property string $total_amount
 * @property string|null $justification
 * @property string|null $xml_path
 * @property string|null $receipt_path
 */
#[Fillable(['expense_report_id', 'expense_type_id', 'people_count', 'line_number', 'receipt_type', 'invoice_number', 'cfdi_uuid', 'issuer_rfc', 'vendor_name', 'incurred_on', 'subtotal', 'tax_amount', 'total_amount', 'justification', 'xml_path', 'receipt_path'])]
class Expense extends Model
{
    /** @use HasFactory<ExpenseFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'line_number' => 'integer',
            'people_count' => 'integer',
            'receipt_type' => ReceiptType::class,
            'incurred_on' => 'date',
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<ExpenseReport, $this> */
    public function expenseReport(): BelongsTo
    {
        return $this->belongsTo(ExpenseReport::class);
    }

    /** @return BelongsTo<ExpenseType, $this> */
    public function expenseType(): BelongsTo
    {
        return $this->belongsTo(ExpenseType::class);
    }
}
