import { TriangleAlert } from 'lucide-react';
import { formatKm } from '@/components/requisitions/vehicle-inspection-dialog';
import { cn } from '@/lib/utils';
import type { ScheduledService } from '@/types';

function formatDays(days: number): string {
    return days === 1 ? '1 día' : `${days} días`;
}

/**
 * How close a service is: "en 400 km o 62 días", "toca hoy" or "vencido por 200 km".
 */
export function describeDue(service: ScheduledService): string {
    const { remaining_days: days, remaining_km: km } = service;

    if (service.status === 'overdue') {
        const exceeded = [
            km !== null && km < 0 && formatKm(-km),
            days !== null && days < 0 && formatDays(-days),
        ].filter(Boolean);

        return exceeded.length > 0
            ? `vencido por ${exceeded.join(' y ')}`
            : 'ya le toca';
    }

    if (days === 0) {
        return 'toca hoy';
    }

    return `en ${[km !== null && formatKm(km), days !== null && formatDays(days)].filter(Boolean).join(' o ')}`;
}

/**
 * The services of a vehicle that are close or overdue, one per line. They only warn.
 */
export function ServiceWarnings({
    services,
    className,
}: {
    services: ScheduledService[];
    className?: string;
}) {
    if (services.length === 0) {
        return null;
    }

    return (
        <ul className={cn('grid gap-1 text-sm font-medium', className)}>
            {services.map((service) => (
                <li
                    key={service.id}
                    className={cn(
                        'flex items-start gap-1.5',
                        service.status === 'overdue'
                            ? 'text-destructive-foreground'
                            : 'text-amber-700 dark:text-amber-300',
                    )}
                >
                    <TriangleAlert
                        aria-hidden="true"
                        className="mt-0.5 size-3.5 shrink-0"
                    />
                    <span className="wrap-anywhere">
                        {service.name}: {describeDue(service)}
                    </span>
                </li>
            ))}
        </ul>
    );
}
