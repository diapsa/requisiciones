<?php

namespace App\Services\ExpenseReports;

use App\Enums\ReceiptType;
use App\Models\Expense;
use App\Models\ExpenseReport;
use Brick\Math\BigDecimal;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class SaveExpense
{
    /**
     * Private disk where receipts and CFDI XML files are kept; they are only served through ExpenseFileController.
     */
    public const string FileDisk = 'local';

    /**
     * Add an expense to a draft report, or change one. The subtotal is the total minus the IVA, so the three amounts
     * always agree. A new receipt or XML replaces the previous file, and the files that no longer apply (a receipt
     * when there is none, an XML when it is not an invoice) are removed.
     *
     * @param  array{expense_type_id: int, people_count: int|null, receipt_type: ReceiptType, incurred_on: string, vendor_name: string, total_amount: string, tax_amount: string, invoice_number: string|null, cfdi_uuid: string|null, issuer_rfc: string|null, justification: string|null}  $attributes
     */
    public function handle(ExpenseReport $expenseReport, Expense $expense, array $attributes, ?UploadedFile $receipt, ?UploadedFile $xml): Expense
    {
        $directory = "expenses/{$expenseReport->id}";
        $newReceiptPath = $receipt?->store($directory, self::FileDisk) ?: null;
        $newXmlPath = $xml?->store($directory, self::FileDisk) ?: null;
        $previousPaths = [];

        try {
            $expense = DB::transaction(function () use ($expenseReport, $expense, $attributes, $newReceiptPath, $newXmlPath, &$previousPaths): Expense {
                $expenseReport = ExpenseReport::query()
                    ->whereKey($expenseReport->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                Gate::authorize('update', $expenseReport);

                if ($expense->exists) {
                    $expense = $expenseReport->expenses()->whereKey($expense->getKey())->firstOrFail();
                }

                $previousPaths = array_filter([$expense->receipt_path, $expense->xml_path]);
                $receiptType = $attributes['receipt_type'];

                if ($receiptType !== ReceiptType::NoReceipt && ($newReceiptPath ?? $expense->receipt_path) === null) {
                    throw ValidationException::withMessages(['receipt' => 'Adjunta el comprobante del gasto.']);
                }

                $expense->fill([
                    ...$attributes,
                    'subtotal' => (string) BigDecimal::of($attributes['total_amount'])->minus($attributes['tax_amount'])->toScale(2),
                    'receipt_path' => $receiptType === ReceiptType::NoReceipt ? null : ($newReceiptPath ?? $expense->receipt_path),
                    'xml_path' => $receiptType === ReceiptType::CfdiInvoice ? ($newXmlPath ?? $expense->xml_path) : null,
                ]);

                if (! $expense->exists) {
                    $expense->expense_report_id = $expenseReport->id;
                    $expense->line_number = (int) $expenseReport->expenses()->max('line_number') + 1;
                }

                $expense->save();

                return $expense;
            });
        } catch (Throwable $exception) {
            Storage::disk(self::FileDisk)->delete(array_filter([$newReceiptPath, $newXmlPath]));

            throw $exception;
        }

        $unusedPaths = array_diff($previousPaths, array_filter([$expense->receipt_path, $expense->xml_path]));
        Storage::disk(self::FileDisk)->delete(array_values($unusedPaths));

        return $expense;
    }
}
