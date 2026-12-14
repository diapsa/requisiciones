<?php

namespace App\Enums;

/**
 * Why a vehicle went to the workshop.
 */
enum MaintenanceType: string
{
    case Preventive = 'preventive';
    case Corrective = 'corrective';

    /**
     * Name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Preventive => 'Preventivo',
            self::Corrective => 'Correctivo',
        };
    }

    /**
     * Options for a select: [['value' => 'preventive', 'label' => 'Preventivo'], ...].
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type): array => ['value' => $type->value, 'label' => $type->label()],
            self::cases(),
        );
    }
}
