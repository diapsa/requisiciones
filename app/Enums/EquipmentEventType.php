<?php

namespace App\Enums;

/**
 * What happened to an equipment or to one of its articles (see EquipmentEvent).
 */
enum EquipmentEventType: string
{
    case Added = 'added';
    case Edited = 'edited';
    case HandedOut = 'handed_out';
    case NotReceived = 'not_received';
    case Returned = 'returned';
    case Reviewed = 'reviewed';
    case Replaced = 'replaced';
    case Retired = 'retired';

    /**
     * Name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Added => 'Alta',
            self::Edited => 'Edición',
            self::HandedOut => 'Entrega',
            self::NotReceived => 'Dice que no lo recibió',
            self::Returned => 'Devolución',
            self::Reviewed => 'Revisión de inventario',
            self::Replaced => 'Reposición',
            self::Retired => 'Baja',
        };
    }
}
