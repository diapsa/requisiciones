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
     * Cash is handed over in person, so there may be no receipt to upload. It only happens when settling a balance.
     */
    public function needsProof(): bool
    {
        return $this !== self::Cash;
    }

    /**
     * Options for the advance's select, transfer first because it is the usual one: [['value' => 'transfer', 'label' => 'Transferencia'], ...].
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return self::toOptions(self::advanceMethods());
    }

    /**
     * Options for the select of whoever returns the leftover, with cash.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function refundOptions(): array
    {
        return self::toOptions(self::depositMethods());
    }

    /**
     * How the advance is deposited: never in cash.
     *
     * @return list<self>
     */
    public static function advanceMethods(): array
    {
        return [self::Transfer, self::Card];
    }

    /**
     * How an employee returns money or DIAPSA reimburses it when the balance is settled; cash is allowed here.
     *
     * @return list<self>
     */
    public static function depositMethods(): array
    {
        return [self::Transfer, self::Cash, self::Card];
    }

    /**
     * @param  list<self>  $methods
     * @return list<array{value: string, label: string}>
     */
    private static function toOptions(array $methods): array
    {
        return array_map(
            fn (self $method): array => ['value' => $method->value, 'label' => $method->label()],
            $methods,
        );
    }
}
