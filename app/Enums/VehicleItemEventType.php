<?php

namespace App\Enums;

/**
 * What happened to an article of a vehicle (see VehicleItemEvent).
 */
enum VehicleItemEventType: string
{
    case Added = 'added';
    case Edited = 'edited';
    case Departure = 'departure';
    case Arrival = 'arrival';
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
            self::Departure => 'Revisión al salir',
            self::Arrival => 'Revisión al regresar',
            self::Replaced => 'Reposición',
            self::Retired => 'Baja',
        };
    }
}
