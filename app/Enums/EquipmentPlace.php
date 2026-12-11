<?php

namespace App\Enums;

/**
 * Where an equipment or an article is kept in its city. «Campo» is not a place: it comes from the trip it is out on.
 */
enum EquipmentPlace: string
{
    case Safe = 'safe';
    case Office = 'office';
    case CarryingCase = 'case';

    /**
     * Name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Safe => 'Caja fuerte',
            self::Office => 'Oficina',
            self::CarryingCase => 'Maletín',
        };
    }

    /**
     * Options for a select: [['value' => 'safe', 'label' => 'Caja fuerte'], ...].
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $place): array => ['value' => $place->value, 'label' => $place->label()],
            self::cases(),
        );
    }
}
