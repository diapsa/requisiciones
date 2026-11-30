<?php

namespace App\Enums;

/**
 * Money that moves between DIAPSA and the employee (docs/reglas-de-negocio.md#saldo-y-cierre).
 */
enum PaymentType: string
{
    /** The advance the manager deposits and the requester registers. */
    case Advance = 'advance';

    /** DIAPSA pays back what the employee spent over the advance. */
    case Reimbursement = 'reimbursement';

    /** The employee gives back what was left. */
    case Refund = 'refund';

    /** What was left is taken from the employee's payroll. */
    case PayrollDeduction = 'payroll_deduction';

    /**
     * Name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Advance => 'Anticipo',
            self::Reimbursement => 'Reembolso',
            self::Refund => 'Devolución del sobrante',
            self::PayrollDeduction => 'Descuento de nómina',
        };
    }
}
