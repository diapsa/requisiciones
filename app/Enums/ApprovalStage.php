<?php

namespace App\Enums;

/**
 * Who records an approval and when (docs/reglas-de-negocio.md#autorizaciones-approvals).
 */
enum ApprovalStage: string
{
    case Coordinator = 'coordinator';
    case Manager = 'manager';
    case DepositConfirmation = 'deposit_confirmation';

    /** The requester registers the leftover they returned and the manager may reject it. */
    case Refund = 'refund';

    /**
     * Name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Coordinator => 'Coordinador',
            self::Manager => 'Gerente',
            self::DepositConfirmation => 'Confirmación del depósito',
            self::Refund => 'Devolución del sobrante',
        };
    }
}
