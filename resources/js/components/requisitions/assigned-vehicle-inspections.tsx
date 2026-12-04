import { Link } from '@inertiajs/react';
import { CarFront, ChevronRight, ClipboardCheck } from 'lucide-react';
import { vehicleName } from '@/components/requisitions/vehicle-inspection-dialog';
import { formatDate } from '@/lib/catalogs';
import { show } from '@/routes/requisitions';
import type { AssignedVehicleInspection } from '@/types';

/**
 * The vehicle checks the signed-in user was made responsible for and has not filled in yet, so they find them
 * without depending on someone telling them.
 */
export function AssignedVehicleInspections({
    inspections,
}: {
    inspections: AssignedVehicleInspection[];
}) {
    return (
        <section
            aria-labelledby="assigned-inspections-title"
            className="grid gap-3 rounded-xl border border-brand-orange/50 bg-brand-orange/5 p-4"
        >
            <h3
                id="assigned-inspections-title"
                className="flex items-center gap-2 font-semibold"
            >
                <ClipboardCheck className="size-5 text-brand-navy dark:text-brand-orange" />
                {inspections.length === 1
                    ? 'Tienes un vehículo por revisar'
                    : `Tienes ${inspections.length} vehículos por revisar`}
            </h3>
            <ul className="grid gap-2">
                {inspections.map((inspection) => (
                    <li key={inspection.id}>
                        <Link
                            href={show(inspection.requisition_id)}
                            className="flex items-center gap-3 rounded-lg border bg-background px-4 py-3 text-sm transition-colors hover:bg-muted/50"
                        >
                            <CarFront className="size-5 shrink-0 text-muted-foreground" />
                            <span className="grid min-w-0 flex-1 gap-0.5">
                                <span className="font-medium wrap-anywhere">
                                    {vehicleName(inspection.vehicle)}
                                </span>
                                <span className="truncate text-muted-foreground">
                                    <span className="font-mono">
                                        {inspection.number}
                                    </span>{' '}
                                    · sale el {formatDate(inspection.starts_on)}{' '}
                                    · {inspection.service_description}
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
