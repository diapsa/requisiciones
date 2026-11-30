<?php

namespace App\Enums;

/**
 * How the money was handed over.
 */
enum PaymentMethod: string
{
    case Transfer = 'transfer';
    case Cash = 'cash';
    case Card = 'card';
    case Payroll = 'payroll';

    /**
     * Name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Transfer => 'Transferencia',
            self::Cash => 'Efectivo',
            self::Card => 'Depósito a tarjeta',
            self::Payroll => 'Nómina',
        };
    }

    /**
     * Cash is handed over in person, so there may be no receipt to upload.
     */
    public function needsProof(): bool
    {
        return $this !== self::Cash;
    }

    /**
     * Options for a select, transfer first because it is the usual one: [['value' => 'transfer', 'label' => 'Transferencia'], ...].
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $method): array => ['value' => $method->value, 'label' => $method->label()],
            self::depositMethods(),
        );
    }

    /** @return list<self> */
    public static function depositMethods(): array
    {
        return [self::Transfer, self::Cash, self::Card];
    }
}
