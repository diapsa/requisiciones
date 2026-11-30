<?php

namespace App\Services\Requisitions;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStage;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\RequisitionStatus;
use App\Models\Payment;
use App\Models\Requisition;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;

class RegisterDeposit
{
    /**
     * Private disk where the proofs are kept; they are only served through DepositProofController.
     */
    public const string ProofDisk = 'local';

    /**
     * Record an advance the requester received (docs/reglas-de-negocio.md#autorizaciones-approvals):
     * the payment with its proof, the requester's confirmation in the approval history and, with the
     * first deposit, the requisition moves to "advance received". Later deposits add up.
     *
     * @param  array{paid_on: string, amount: string, payment_method: PaymentMethod, reference: string|null}  $attributes
     */
    public function handle(Requisition $requisition, User $requester, array $attributes, ?UploadedFile $proof): Payment
    {
        $proofPath = $proof?->store("payments/{$requisition->id}", self::ProofDisk) ?: null;

        try {
            return DB::transaction(function () use ($requisition, $requester, $attributes, $proofPath): Payment {
                $requisition = $requisition->lockForOpenMutation();
                Gate::forUser($requester)->authorize('registerDeposit', $requisition);

                $payment = $requisition->payments()->create([
                    ...$attributes,
                    'type' => PaymentType::Advance,
                    'proof_path' => $proofPath,
                ]);

                $payment->approvals()->create([
                    'approver_id' => $requester->id,
                    'stage' => ApprovalStage::DepositConfirmation,
                    'decision' => ApprovalDecision::Confirmed,
                    'decided_at' => now(),
                ]);

                if ($requisition->status === RequisitionStatus::Approved) {
                    $requisition->update(['status' => RequisitionStatus::AdvanceReceived]);
                }

                return $payment;
            });
        } catch (Throwable $exception) {
            if ($proofPath !== null) {
                Storage::disk(self::ProofDisk)->delete($proofPath);
            }

            throw $exception;
        }
    }
}
