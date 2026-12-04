<?php

namespace App\Enums;

/**
 * How a point of the vehicle inspection was found.
 */
enum InspectionResult: string
{
    case Ok = 'ok';
    case NeedsAttention = 'needs_attention';
    case NotApplicable = 'not_applicable';

    /**
     * Name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Ok => 'Bien',
            self::NeedsAttention => 'Requiere atención',
            self::NotApplicable => 'No aplica',
        };
    }

    /**
     * Options for the checklist, in the order they are offered: [['value' => 'ok', 'label' => 'Bien'], ...].
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $result): array => ['value' => $result->value, 'label' => $result->label()],
            self::cases(),
        );
    }
}
