<?php

namespace App\Enums;

/**
 * How full the tank is when the vehicle leaves and when it comes back, as the gauge reads it.
 */
enum FuelLevel: string
{
    case Reserve = 'reserve';
    case Quarter = 'quarter';
    case Half = 'half';
    case ThreeQuarters = 'three_quarters';
    case Full = 'full';

    /**
     * Name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Reserve => 'Reserva',
            self::Quarter => '1/4',
            self::Half => '1/2',
            self::ThreeQuarters => '3/4',
            self::Full => 'Lleno',
        };
    }

    /**
     * The gauge from empty to full: [['value' => 'reserve', 'label' => 'Reserva'], ...].
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $level): array => ['value' => $level->value, 'label' => $level->label()],
            self::cases(),
        );
    }
}
