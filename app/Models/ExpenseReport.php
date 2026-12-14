<?php

namespace App\Models;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStage;
use App\Enums\ExpenseReportStatus;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Database\Factories\ExpenseReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $sequence
 * @property ExpenseReportStatus $status
 * @property string|null $notes
 * @property CarbonImmutable|null $submitted_at
 */
#[Fillable(['requisition_id', 'sequence', 'status', 'notes', 'submitted_at'])]
class ExpenseReport extends Model
{
    /** @use HasFactory<ExpenseReportFactory> */
    use HasFactory, SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'status' => ExpenseReportStatus::class,
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * Sum of its expenses, added with exact decimals.
     */
    public function totalAmount(): string
    {
        return (string) $this->expenses()
            ->get()
            ->reduce(fn (BigDecimal $total, Expense $expense): BigDecimal => $total->plus($expense->total_amount), BigDecimal::zero())
            ->toScale(2);
    }

    /** @return BelongsTo<Requisition, $this> */
    public function requisition(): BelongsTo
    {
        return $this->belongsTo(Requisition::class);
    }

    /** @return HasMany<Expense, $this> */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /** @return MorphMany<Approval, $this> */
    public function approvals(): MorphMany
    {
        return $this->morphMany(Approval::class, 'approvable');
    }

    /** @return MorphMany<Approval, $this> */
    public function coordinatorApprovals(): MorphMany
    {
        return $this->approvals()
            ->where('stage', ApprovalStage::Coordinator->value)
            ->where('decision', ApprovalDecision::Approved->value);
    }

    /**
     * Sent reports waiting for the user's review: the coordinator sees the ones not yet approved by a coordinator,
     * the manager the ones a coordinator already approved, and the administrator all of them.
     * Nobody reviews the reports of their own requisitions.
     *
     * @param  Builder<ExpenseReport>  $query
     */
    public function scopeAwaitingReviewBy(Builder $query, User $user): void
    {
        $query->where('status', ExpenseReportStatus::Submitted)
            ->whereHas('requisition', fn (Builder $requisition) => $requisition->where('requester_id', '!=', $user->id))
            ->when(! $user->can('approve team expense reports'), fn (Builder $reports) => $reports->whereHas('coordinatorApprovals'))
            ->when(! $user->can('review expense reports'), fn (Builder $reports) => $reports->whereDoesntHave('coordinatorApprovals'));
    }

    public function currentApprovalStage(): ?ApprovalStage
    {
        if ($this->status !== ExpenseReportStatus::Submitted) {
            return null;
        }

        $coordinatorApproved = array_key_exists(
            'coordinator_approvals_exists',
            $this->getAttributes(),
        )
            ? (bool) $this->getAttribute('coordinator_approvals_exists')
            : $this->coordinatorApprovals()->exists();

        return $coordinatorApproved
            ? ApprovalStage::Manager
            : ApprovalStage::Coordinator;
    }
}
