import { Link } from '@inertiajs/react';
import { CarFront, ChevronRight, Flag } from 'lucide-react';
import { vehicleName } from '@/components/requisitions/vehicle-inspection-dialog';
import { formatDate } from '@/lib/catalogs';
import { show } from '@/routes/requisitions';
import type { PendingVehicleArrival } from '@/types';

/**
 * The vehicles that should already be back and whose arrival the signed-in user can still record.
 */
export function PendingVehicleArrivals({
    arrivals,
}: {
    arrivals: PendingVehicleArrival[];
}) {
    return (
        <section
            aria-labelledby="pending-arrivals-title"
            className="grid gap-3 rounded-xl border border-brand-orange/50 bg-brand-orange/5 p-4"
        >
            <h2
                id="pending-arrivals-title"
                className="flex items-center gap-2 font-semibold"
            >
                <Flag className="size-5 text-brand-navy dark:text-brand-orange" />
                {arrivals.length === 1
                    ? 'Falta registrar el regreso de un vehículo'
                    : `Falta registrar el regreso de ${arrivals.length} vehículos`}
            </h2>
            <ul className="grid gap-2">
                {arrivals.map((arrival) => (
                    <li key={arrival.id}>
                        <Link
                            href={show(arrival.requisition_id)}
                            className="flex items-center gap-3 rounded-lg border bg-card px-4 py-3 text-sm transition-colors hover:bg-muted/50"
                        >
                            <CarFront className="size-5 shrink-0 text-muted-foreground" />
                            <span className="grid min-w-0 flex-1 gap-0.5">
                                <span className="font-medium wrap-anywhere">
                                    {vehicleName(arrival.vehicle)}
                                </span>
                                <span className="truncate text-muted-foreground">
                                    <span className="font-mono">
                                        {arrival.number}
                                    </span>{' '}
                                    · regreso el {formatDate(arrival.ends_on)} ·{' '}
                                    {arrival.service_description}
                                </span>
                            </span>
                            <ChevronRight className="size-4 shrink-0 text-muted-foreground" />
                        </Link>
                    </li>
                ))}
            </ul>
        </section>
    );
}
