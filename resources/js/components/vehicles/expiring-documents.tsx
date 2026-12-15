import { Link } from '@inertiajs/react';
import { CarFront, ChevronRight, ShieldAlert } from 'lucide-react';
import { vehicleName } from '@/components/requisitions/vehicle-inspection-dialog';
import { DocumentWarnings } from '@/components/vehicles/document-warnings';
import { index } from '@/routes/vehicles';
import type { VehicleWithExpiringDocuments } from '@/types';

/**
 * The vehicles whose insurance or verification has to be renewed soon, or should have been renewed already.
 */
export function ExpiringDocuments({
    vehicles,
}: {
    vehicles: VehicleWithExpiringDocuments[];
}) {
    return (
        <section
            aria-labelledby="expiring-documents-title"
            className="grid gap-3 rounded-xl border border-brand-orange/50 bg-brand-orange/5 p-4"
        >
            <h2
                id="expiring-documents-title"
                className="flex items-center gap-2 font-semibold"
            >
                <ShieldAlert className="size-5 text-brand-navy dark:text-brand-orange" />
                {vehicles.length === 1
                    ? 'A un vehículo se le vence el seguro o la verificación'
                    : `A ${vehicles.length} vehículos se les vence el seguro o la verificación`}
            </h2>
            <ul className="grid gap-2">
                {vehicles.map((vehicle) => (
                    <li key={vehicle.id}>
                        <Link
                            href={index()}
                            className="flex items-center gap-3 rounded-lg border bg-card px-4 py-3 text-sm transition-colors hover:bg-muted/50"
                        >
                            <CarFront className="size-5 shrink-0 text-muted-foreground" />
                            <div className="grid min-w-0 flex-1 gap-1">
                                <span className="font-medium wrap-anywhere">
                                    {vehicleName(vehicle)}
                                </span>
                                <DocumentWarnings
                                    warnings={vehicle.document_warnings}
                                />
                            </div>
                            <ChevronRight className="size-4 shrink-0 text-muted-foreground" />
                        </Link>
                    </li>
                ))}
            </ul>
        </section>
    );
}
