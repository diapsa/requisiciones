<?php

namespace App\Enums;

/**
 * When the vehicle is photographed: before the trip, when the inspection is filled in, or when it comes back.
 */
enum InspectionMoment: string
{
    case Departure = 'departure';
    case Arrival = 'arrival';

    /**
     * Name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Departure => 'Salida',
            self::Arrival => 'Regreso',
        };
    }
}
