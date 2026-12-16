<?php

namespace App\Services\Requisitions;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStage;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Models\Payment;
use App\Models\Requisition;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class RegisterRefund
{
    public function __construct(private CalculateRequisitionSettlement $calculateSettlement) {}

    /**
     * Record the leftover the requester returned (docs/reglas-de-negocio.md#saldo-y-cierre): the payment for the whole
     * pending balance, with its proof, and who registered it in the approval history. The requisition stays open until
     * the manager checks it and closes it.
     *
     * @param  array{expected_balance: string, paid_on: string, payment_method: PaymentMethod, reference: string|null}  $attributes
     */
    public function handle(Requisition $requisition, User $requester, array $attributes, ?UploadedFile $proof): Payment
    {
        $proofPath = $proof?->store("payments/{$requisition->id}", RegisterDeposit::ProofDisk);

        if ($proofPath === false) {
            throw ValidationException::withMessages(['proof' => 'No se pudo guardar el comprobante.']);
        }

        try {
            return DB::transaction(function () use ($requisition, $requester, $attributes, $proofPath): Payment {
                $requisition = $requisition->lockForOpenMutation();
                Gate::forUser($requester)->authorize('registerRefund', $requisition);

                if (($blocker = $requisition->settlementBlocker()) !== null) {
                    throw ValidationException::withMessages(['requisition' => $blocker]);
                }

                $pending = BigDecimal::of($this->calculateSettlement->handle($requisition)['pending_balance']);

                if (! $pending->isPositive()) {
                    throw ValidationException::withMessages(['requisition' => 'No hay sobrante por regresar.']);
                }

                if (! $pending->isEqualTo($attributes['expected_balance'])) {
                    throw ValidationException::withMessages([
                        'requisition' => 'El sobrante cambió. Revisa el importe actualizado antes de registrar la devolución.',
                    ]);
                }

                $payment = $requisition->payments()->create([
                    'type' => PaymentType::Refund,
                    'payment_method' => $attributes['payment_method'],
                    'paid_on' => $attributes['paid_on'],
                    'amount' => (string) $pending->toScale(2),
                    'reference' => $attributes['reference'],
                    'proof_path' => $proofPath,
                ]);

                $payment->approvals()->create([
                    'approver_id' => $requester->id,
                    'stage' => ApprovalStage::Refund,
                    'decision' => ApprovalDecision::Registered,
                    'decided_at' => now(),
                ]);

                return $payment;
            });
        } catch (Throwable $exception) {
            if ($proofPath !== null) {
                Storage::disk(RegisterDeposit::ProofDisk)->delete($proofPath);
            }

            throw $exception;
        }
    }
}
