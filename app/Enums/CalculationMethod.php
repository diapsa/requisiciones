<?php

namespace App\Enums;

/**
 * How a requisition item of an expense type gets its amount (see docs/reglas-de-negocio.md#cálculo-de-cada-partida).
 */
enum CalculationMethod: string
{
    /** Distance ÷ km per liter × fuel price, times the number of trips. */
    case FuelByDistance = 'fuel_by_distance';

    /** People × meal price × days × meals per day. */
    case PerPersonMeals = 'per_person_meals';

    /** The rule is still to be confirmed, so for now it is captured like a fixed amount. */
    case BreakfastReference = 'breakfast_reference';

    /** Price per night × nights. */
    case PerNight = 'per_night';

    /** Unit price × quantity. */
    case Fixed = 'fixed';
}
