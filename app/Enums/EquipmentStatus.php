<?php

namespace App\Enums;

/**
 * Whether an equipment can be taken. It is worked out, never stored (see Equipment::status()).
 */
enum EquipmentStatus: string
{
    case Available = 'available';
    case Out = 'out';
    case Unavailable = 'unavailable';

    /**
     * Name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Available => 'Disponible',
            self::Out => 'En campo',
            self::Unavailable => 'No disponible',
        };
    }

    /**
     * Options for a filter: [['value' => 'available', 'label' => 'Disponible'], ...].
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $status): array => ['value' => $status->value, 'label' => $status->label()],
            self::cases(),
        );
    }
}
