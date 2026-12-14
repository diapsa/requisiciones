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
     * Name shown for documents and equipment, where the question is whether the vehicle carries them.
     */
    public function carriedLabel(): string
    {
        return match ($this) {
            self::Ok => 'Sí',
            self::NeedsAttention => 'No',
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

    /**
     * The same options for documents and equipment: [['value' => 'ok', 'label' => 'Sí'], ...].
     *
     * @return list<array{value: string, label: string}>
     */
    public static function carriedOptions(): array
    {
        return array_map(
            fn (self $result): array => ['value' => $result->value, 'label' => $result->carriedLabel()],
            self::cases(),
        );
    }
}
