<?php

namespace App\Enums;

/**
 * Where a requisition is in its life cycle (see docs/reglas-de-negocio.md#requisición-requisitionsstatus).
 */
enum RequisitionStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case AdvanceReceived = 'advance_received';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    /**
     * Name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::Submitted => 'Enviada',
            self::Approved => 'Autorizada',
            self::Rejected => 'Rechazada',
            self::AdvanceReceived => 'Depósito recibido',
            self::Closed => 'Cerrada',
            self::Cancelled => 'Cancelada',
        };
    }
}
