<?php

namespace App\Services\ExpenseReports;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStage;
use App\Enums\ExpenseReportStatus;
use App\Models\ExpenseReport;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class DecideExpenseReport
{
    public function handle(
        ExpenseReport $expenseReport,
        User $approver,
        ApprovalStage $expectedStage,
        ApprovalDecision $decision,
        ?string $comments,
    ): void {
        DB::transaction(function () use ($expenseReport, $approver, $expectedStage, $decision, $comments): void {
            $report = ExpenseReport::query()
                ->whereKey($expenseReport->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $stage = $report->currentApprovalStage();

            if ($stage === null || $stage !== $expectedStage) {
                throw ValidationException::withMessages([
                    'decision' => 'La etapa cambió. Actualiza la página antes de decidir.',
                ]);
            }

            Gate::forUser($approver)->authorize('decide', $report);

            $status = match ($decision) {
                ApprovalDecision::Rejected => ExpenseReportStatus::Rejected,
                ApprovalDecision::Approved => $stage === ApprovalStage::Manager
                    ? ExpenseReportStatus::Approved
                    : ExpenseReportStatus::Submitted,
                default => throw ValidationException::withMessages([
                    'decision' => 'Elige autorizar o rechazar la comprobación.',
                ]),
            };

            $report->approvals()->create([
                'approver_id' => $approver->id,
                'stage' => $stage,
                'decision' => $decision,
                'comments' => $comments,
                'decided_at' => now(),
            ]);

            if ($report->status !== $status) {
                $report->update(['status' => $status]);
            }
        });
    }
}
