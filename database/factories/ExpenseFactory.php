<?php

namespace Database\Factories;

use App\Enums\ReceiptType;
use App\Models\Expense;
use App\Models\ExpenseReport;
use App\Models\ExpenseType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * A ticket of $116.00 with its IVA, without files.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'expense_report_id' => ExpenseReport::factory(),
            'expense_type_id' => ExpenseType::factory(),
            'line_number' => 1,
            'receipt_type' => ReceiptType::NonFiscalReceipt,
            'vendor_name' => fake()->company(),
            'incurred_on' => now()->toDateString(),
            'subtotal' => '100.00',
            'tax_amount' => '16.00',
            'total_amount' => '116.00',
            'justification' => 'El establecimiento no emite factura.',
        ];
    }
}
