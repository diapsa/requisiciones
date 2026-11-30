/**
 * The data of a Mexican electronic invoice (CFDI) that the expense form needs.
 */
export type CfdiData = {
    uuid: string | null;
    issuerRfc: string | null;
    issuerName: string | null;
    date: string | null;
    total: string | null;
    tax: string | null;
    invoiceNumber: string | null;
};

/**
 * First element with that local name, whatever its namespace prefix (cfdi:, tfd:...).
 */
function firstElement(root: Document | Element, localName: string) {
    return root.getElementsByTagNameNS('*', localName).item(0);
}

/**
 * Read the CFDI XML in the browser, so the form fills itself in. The server still validates every field,
 * so a file that is not a CFDI only means nothing gets filled.
 */
export async function readCfdi(file: File): Promise<CfdiData | null> {
    const document = new DOMParser().parseFromString(
        await file.text(),
        'application/xml',
    );

    if (document.getElementsByTagName('parsererror').length > 0) {
        return null;
    }

    const voucher = firstElement(document, 'Comprobante');

    if (!voucher) {
        return null;
    }

    const issuer = firstElement(voucher, 'Emisor');
    const stamp = firstElement(voucher, 'TimbreFiscalDigital');
    const voucherTaxes = Array.from(voucher.children).find(
        (child) => child.localName === 'Impuestos',
    );
    const series = voucher.getAttribute('Serie');
    const folio = voucher.getAttribute('Folio');

    return {
        uuid: stamp?.getAttribute('UUID')?.toUpperCase() ?? null,
        issuerRfc: issuer?.getAttribute('Rfc')?.toUpperCase() ?? null,
        issuerName: issuer?.getAttribute('Nombre') ?? null,
        date: voucher.getAttribute('Fecha')?.slice(0, 10) ?? null,
        total: voucher.getAttribute('Total'),
        tax: voucherTaxes?.getAttribute('TotalImpuestosTrasladados') ?? null,
        invoiceNumber: [series, folio].filter(Boolean).join('-') || null,
    };
}
