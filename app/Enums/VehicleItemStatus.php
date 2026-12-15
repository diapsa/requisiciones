<?php

namespace App\Enums;

/**
 * Whether a vehicle has one of its articles and, when it does, how it is.
 */
enum VehicleItemStatus: string
{
    case Good = 'good';
    case Fair = 'fair';
    case Poor = 'poor';
    case Missing = 'missing';

    /**
     * Name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Good => 'Bueno',
            self::Fair => 'Regular',
            self::Poor => 'Malo',
            self::Missing => 'Falta',
        };
    }

    /**
     * Whether someone has to explain what happened: it is broken or missing and it was not like that before.
     */
    public function needsExplanation(self $before): bool
    {
        return in_array($this, self::unusable(), true) && $this !== $before;
    }

    /**
     * What has to be replaced. Something worn out still works.
     *
     * @return list<self>
     */
    public static function unusable(): array
    {
        return [self::Poor, self::Missing];
    }
}
