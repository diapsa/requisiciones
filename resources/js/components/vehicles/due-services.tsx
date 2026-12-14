import { Link } from '@inertiajs/react';
import { CarFront, ChevronRight, Wrench } from 'lucide-react';
import { vehicleName } from '@/components/requisitions/vehicle-inspection-dialog';
import { ServiceWarnings } from '@/components/vehicles/service-warnings';
import { index } from '@/routes/vehicles/maintenances';
import type { VehicleWithDueServices } from '@/types';

/**
 * The vehicles that have to go to the workshop soon, or should have gone already.
 */
export function DueServices({
    vehicles,
}: {
    vehicles: VehicleWithDueServices[];
}) {
    return (
        <section
            aria-labelledby="due-services-title"
            className="grid gap-3 rounded-xl border border-brand-orange/50 bg-brand-orange/5 p-4"
        >
            <h2
                id="due-services-title"
                className="flex items-center gap-2 font-semibold"
            >
                <Wrench className="size-5 text-brand-navy dark:text-brand-orange" />
                {vehicles.length === 1
                    ? 'A un vehículo le toca servicio'
                    : `A ${vehicles.length} vehículos les toca servicio`}
            </h2>
            <ul className="grid gap-2">
                {vehicles.map((vehicle) => (
                    <li key={vehicle.id}>
                        <Link
                            href={index(vehicle.id)}
                            className="flex items-center gap-3 rounded-lg border bg-card px-4 py-3 text-sm transition-colors hover:bg-muted/50"
                        >
                            <CarFront className="size-5 shrink-0 text-muted-foreground" />
                            <div className="grid min-w-0 flex-1 gap-1">
                                <span className="font-medium wrap-anywhere">
                                    {vehicleName(vehicle)}
                                </span>
                                <ServiceWarnings
                                    services={vehicle.service_warnings}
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
