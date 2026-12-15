import { ShieldAlert } from 'lucide-react';
import { formatDate } from '@/lib/catalogs';
import { cn } from '@/lib/utils';
import type { DocumentWarning } from '@/types';

/**
 * How close a document is to expiring: "vence en 3 días", "vence hoy" or "vencido desde el 13/12/2026".
 */
export function describeExpiry(warning: DocumentWarning): string {
    if (warning.status === 'overdue') {
        return `vencido desde el ${formatDate(warning.expires_on)}`;
    }

    if (warning.remaining_days === 0) {
        return 'vence hoy';
    }

    return warning.remaining_days === 1
        ? 'vence en 1 día'
        : `vence en ${warning.remaining_days} días`;
}

/**
 * The insurance and verification of a vehicle that are close to expiring or already expired, one per line. They only
 * warn.
 */
export function DocumentWarnings({
    warnings,
    className,
}: {
    warnings: DocumentWarning[];
    className?: string;
}) {
    if (warnings.length === 0) {
        return null;
    }

    return (
        <ul className={cn('grid gap-1 text-sm font-medium', className)}>
            {warnings.map((warning) => (
                <li
                    key={warning.document}
                    className={cn(
                        'flex items-start gap-1.5',
                        warning.status === 'overdue'
                            ? 'text-destructive-foreground'
                            : 'text-amber-700 dark:text-amber-300',
                    )}
                >
                    <ShieldAlert
                        aria-hidden="true"
                        className="mt-0.5 size-3.5 shrink-0"
                    />
                    <span className="wrap-anywhere">
                        {warning.name}: {describeExpiry(warning)}
                    </span>
                </li>
            ))}
        </ul>
    );
}
