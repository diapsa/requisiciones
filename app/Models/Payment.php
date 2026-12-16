<?php

namespace App\Models;

use App\Enums\ApprovalDecision;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use Carbon\CarbonImmutable;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @property PaymentType $type
 * @property PaymentMethod $payment_method
 * @property CarbonImmutable $paid_on
 * @property string $amount
 * @property string|null $reference
 * @property string|null $proof_path
 */
#[Fillable(['requisition_id', 'type', 'payment_method', 'source_account', 'paid_on', 'amount', 'reference', 'proof_path'])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => PaymentType::class,
            'payment_method' => PaymentMethod::class,
            'paid_on' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    /**
     * The movements that count: a refund the manager rejected stays in the history, but the money is still pending
     * (docs/reglas-de-negocio.md#saldo-y-cierre).
     *
     * @param  Builder<Payment>  $query
     */
    public function scopeNotRejected(Builder $query): void
    {
        $query->whereDoesntHave('approvals', fn (Builder $approvals) => $approvals->where('decision', ApprovalDecision::Rejected));
    }

    /**
     * Who rejected the refund, when and why, if somebody did.
     */
    public function rejection(): ?Approval
    {
        return $this->approvals->firstWhere('decision', ApprovalDecision::Rejected);
    }

    /** @return BelongsTo<Requisition, $this> */
    public function requisition(): BelongsTo
    {
        return $this->belongsTo(Requisition::class);
    }

    /** @return MorphMany<Approval, $this> */
    public function approvals(): MorphMany
    {
        return $this->morphMany(Approval::class, 'approvable');
    }
}
