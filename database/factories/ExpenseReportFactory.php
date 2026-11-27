<?php

namespace Database\Factories;

use App\Enums\ExpenseReportStatus;
use App\Enums\RequisitionStatus;
use App\Models\ExpenseReport;
use App\Models\Requisition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExpenseReport>
 */
class ExpenseReportFactory extends Factory
{
    /**
     * The first draft report of an authorized requisition.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'requisition_id' => Requisition::factory()->state(['status' => RequisitionStatus::AdvanceReceived]),
            'sequence' => 1,
            'status' => ExpenseReportStatus::Draft,
        ];
    }
}
