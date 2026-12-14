<?php

namespace App\Enums;

/**
 * How close the next service of a vehicle is. It only warns; a vehicle with an overdue service can still be used.
 */
enum ServiceStatus: string
{
    case OnTime = 'on_time';
    case Soon = 'soon';
    case Overdue = 'overdue';
}
