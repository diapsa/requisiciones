<?php

namespace App\Enums;

/**
 * What the approver decided. Coordinators and managers approve, reject or return;
 * the requester confirms the deposit when registering it and registers the leftover they return.
 */
enum ApprovalDecision: string
{
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Returned = 'returned';
    case Confirmed = 'confirmed';
    case Registered = 'registered';

    /**
     * Name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Approved => 'Autorizó',
            self::Rejected => 'Rechazó',
            self::Returned => 'Devolvió para corregir',
            self::Confirmed => 'Confirmó el depósito',
            self::Registered => 'Registró la devolución',
        };
    }
}
