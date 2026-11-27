<?php

namespace App\Services\Requisitions;

use App\Actions\Requisitions\RegisterDeposit;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\RequisitionStatus;
use App\Models\Requisition;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class CloseRequisitionSettlement
{
    public function __construct(private CalculateRequisitionSettlement $calculateSettlement) {}

    /** @param array{expected_balance: string, type: PaymentType|null, paid_on: string|null, payment_method: PaymentMethod|null, reference: string|null} $attributes */
    public function handle(Requisition $requisition, User $actor, array $attributes, ?UploadedFile $proof): void
    {
        $proofPath = $proof?->store("payments/{$requisition->id}", RegisterDeposit::ProofDisk);

        if ($proofPath === false) {
            throw ValidationException::withMessages(['proof' => 'No se pudo guardar el comprobante.']);
        }

        try {
            DB::transaction(function () use ($requisition, $actor, $attributes, $proofPath): void {
                $locked = Requisition::query()->whereKey($requisition->getKey())->lockForUpdate()->firstOrFail();

                Gate::forUser($actor)->authorize('closeSettlement', $locked);

                if (($blocker = $locked->settlementBlocker()) !== null) {
                    throw ValidationException::withMessages(['settlement' => $blocker]);
                }

                $pending = BigDecimal::of($this->calculateSettlement->handle($locked)['pending_balance']);

                if (! $pending->isEqualTo($attributes['expected_balance'])) {
                    throw ValidationException::withMessages([
                        'expected_balance' => 'El saldo cambió. Revisa el importe actualizado antes de cerrar.',
                    ]);
                }

                $type = $attributes['type'];
                $allowedTypes = match (true) {
                    $pending->isPositive() => [PaymentType::Refund, PaymentType::PayrollDeduction],
                    $pending->isNegative() => [PaymentType::Reimbursement],
                    default => [null],
                };

                if (! in_array($type, $allowedTypes, true)) {
                    throw ValidationException::withMessages([
                        'type' => 'El movimiento no corresponde al saldo pendiente.',
                    ]);
                }

                if ($type !== null) {
                    $amount = $pending->abs();

                    if ($amount->isGreaterThan('9999999999.99')) {
                        throw ValidationException::withMessages([
                            'settlement' => 'El importe excede el máximo para un movimiento.',
                        ]);
                    }

                    $locked->payments()->create([
                        'type' => $type,
                        'payment_method' => $type === PaymentType::PayrollDeduction
                            ? PaymentMethod::Payroll
                            : $attributes['payment_method'],
                        'paid_on' => $attributes['paid_on'],
                        'amount' => (string) $amount->toScale(2),
                        'reference' => $attributes['reference'],
                        'proof_path' => $proofPath,
                    ]);
                }

                $locked->update([
                    'status' => RequisitionStatus::Closed,
                    'closed_at' => now(),
                    'closed_by' => $actor->id,
                ]);
            });
        } catch (Throwable $exception) {
            if ($proofPath !== null) {
                Storage::disk(RegisterDeposit::ProofDisk)->delete($proofPath);
            }

            throw $exception;
        }
    }
}
