<?php

namespace App\Enums;

/**
 * The state of an equipment, of one of the articles it includes or of something a vehicle carries.
 */
enum EquipmentCondition: string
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
            self::Good => 'Buena',
            self::Fair => 'Media',
            self::Poor => 'Mala',
            self::Missing => 'Falta',
        };
    }

    /**
     * Whether it can be taken to a service.
     */
    public function isUsable(): bool
    {
        return ! in_array($this, self::unusable(), true);
    }

    /**
     * Whether someone has to explain what happened: it is broken or lost and it was not like that before.
     */
    public function needsExplanation(self $before): bool
    {
        return ! $this->isUsable() && $this !== $before;
    }

    /**
     * @return list<self>
     */
    public static function unusable(): array
    {
        return [self::Poor, self::Missing];
    }

    /**
     * Options for a select: [['value' => 'good', 'label' => 'Buena'], ...].
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $condition): array => ['value' => $condition->value, 'label' => $condition->label()],
            self::cases(),
        );
    }
}
