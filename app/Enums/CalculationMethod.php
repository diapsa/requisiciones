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

    /** People × daily rate × days: breakfast at a hotel, or the pantry when staying at an Airbnb. */
    case PerPersonDaily = 'per_person_daily';

    /** Price per night × nights. */
    case PerNight = 'per_night';

    /** Unit price × quantity. */
    case Fixed = 'fixed';
}
