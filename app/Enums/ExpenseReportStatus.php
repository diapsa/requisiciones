<?php

namespace App\Enums;

/**
 * Where an expense report is (see docs/reglas-de-negocio.md#comprobación-expense_reportsstatus).
 */
enum ExpenseReportStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';

    /**
     * Name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::Submitted => 'Enviada',
            self::Approved => 'Aprobada',
            self::Rejected => 'Rechazada',
        };
    }
}
