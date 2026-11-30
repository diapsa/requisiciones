<?php

namespace App\Enums;

/**
 * What backs an expense (docs/reglas-de-negocio.md#políticas-compromisos-del-solicitante): invoices are preferred,
 * and a ticket or no receipt at all has to be justified.
 */
enum ReceiptType: string
{
    case CfdiInvoice = 'cfdi_invoice';
    case NonFiscalReceipt = 'non_fiscal_receipt';
    case NoReceipt = 'no_receipt';

    /**
     * Name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::CfdiInvoice => 'Factura',
            self::NonFiscalReceipt => 'Ticket o nota',
            self::NoReceipt => 'Sin comprobante',
        };
    }

    /**
     * Only an invoice speaks for itself; anything else needs a reason.
     */
    public function needsJustification(): bool
    {
        return $this !== self::CfdiInvoice;
    }

    /**
     * Options for a select, invoice first: [['value' => 'cfdi_invoice', 'label' => 'Factura'], ...].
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
