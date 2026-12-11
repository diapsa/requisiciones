<?php

namespace App\Enums;

/**
 * Where an equipment is in the trip that asked for it. It is worked out from the dates of the loan.
 */
enum EquipmentLoanStatus: string
{
    case Requested = 'requested';
    case Out = 'out';
    case Returned = 'returned';

    /**
     * Name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Por entregar',
            self::Out => 'En campo',
            self::Returned => 'Devuelto',
        };
    }
}
