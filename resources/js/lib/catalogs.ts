const currencyFormatter = new Intl.NumberFormat('es-MX', {
    style: 'currency',
    currency: 'MXN',
});

const numberFormatter = new Intl.NumberFormat('es-MX', {
    maximumFractionDigits: 2,
});

/**
 * "1 requisición" or "3 requisiciones".
 */
export function formatRequisitionCount(count: number): string {
    return count === 1 ? '1 requisición' : `${count} requisiciones`;
}

/**
 * Format a decimal string from the server ("1250.50") as Mexican pesos.
 */
export function formatCurrency(amount: string): string {
    return currencyFormatter.format(Number(amount));
}

/**
 * Format a decimal string from the server ("12.50") without trailing zeros.
 */
export function formatNumber(value: string): string {
    return numberFormatter.format(Number(value));
}

/**
 * Units that only mean "one lump sum" and add nothing next to the quantity.
 */
const lumpSumUnits = new Set(['único', 'unico']);

/**
 * A catalog unit ("TICKET", "NOCHE") as it reads in a sentence: lowercase and, when the quantity is not one,
 * in plural ("2 tickets", "3 noches"). Lump-sum units ("ÚNICO") are left out, so the quantity stands alone.
 */
export function formatUnit(unit: string, quantity: number): string {
    const word = unit.trim().toLocaleLowerCase('es-MX');

    if (word === '' || lumpSumUnits.has(word)) {
        return '';
    }

    if (quantity === 1) {
        return word;
    }

    if (word.endsWith('z')) {
        return `${word.slice(0, -1)}ces`;
    }

    return /[lnrdj]$/.test(word) ? `${word}es` : `${word}s`;
}

/**
 * Format a "YYYY-MM-DD" date as "DD/MM/YYYY" without going through Date, so the time zone cannot shift the day.
 */
export function formatDate(date: string): string {
    const [year, month, day] = date.split('-');

    return `${day}/${month}/${year}`;
}

/**
 * Today's local date as "YYYY-MM-DD".
 */
export function today(): string {
    const now = new Date();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');

    return `${now.getFullYear()}-${month}-${day}`;
}

const dateRangeFormatter = new Intl.DateTimeFormat('es-MX', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: 'UTC',
});

/**
 * Two "YYYY-MM-DD" dates as a short range ("3–5 dic 2026"), read as UTC so the time zone cannot shift them.
 */
export function formatDateRange(startsOn: string, endsOn: string): string {
    return dateRangeFormatter.formatRange(
        new Date(`${startsOn}T00:00:00Z`),
        new Date(`${endsOn}T00:00:00Z`),
    );
}

const relativeDayFormatter = new Intl.RelativeTimeFormat('es-MX', {
    numeric: 'auto',
});

/**
 * How many calendar days ago something happened, in words ("hoy", "ayer", "hace 4 días").
 */
export function formatDaysAgo(timestamp: string): string {
    const then = new Date(timestamp);
    const now = new Date();
    const days = Math.round(
        (Date.UTC(then.getFullYear(), then.getMonth(), then.getDate()) -
            Date.UTC(now.getFullYear(), now.getMonth(), now.getDate())) /
            86_400_000,
    );

    return relativeDayFormatter.format(days, 'day');
}
