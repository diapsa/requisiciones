import { CarFront, ClipboardCheck, Package, Wrench } from 'lucide-react';
import { PageTabs } from '@/components/page-tabs';
import { formatKm } from '@/components/requisitions/vehicle-inspection-dialog';
import { Badge } from '@/components/ui/badge';
import { index as inspections } from '@/routes/vehicles/inspections';
import { index as items } from '@/routes/vehicles/items';
import { index as maintenances } from '@/routes/vehicles/maintenances';
import type { VehicleHeading } from '@/types';

/**
 * Which vehicle it is and the parts of its record: what is done to it, what it carries and how it was found on each
 * trip. It is the same on all of them, so it is clear they belong to the vehicle and not to one another.
 */
export function VehicleHeader({ vehicle }: { vehicle: VehicleHeading }) {
    return (
        <header className="flex flex-col gap-5">
            <div className="flex items-center gap-4">
                <span className="flex size-12 shrink-0 items-center justify-center rounded-xl bg-brand-orange/15 text-brand-navy dark:text-brand-orange">
                    <CarFront aria-hidden="true" className="size-6" />
                </span>
                <div className="grid min-w-0 gap-1">
                    <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <h1 className="text-2xl font-semibold tracking-tight wrap-anywhere sm:text-[1.75rem] sm:leading-9">
                            {vehicle.model}
                        </h1>
                        {!vehicle.is_active && (
                            <Badge variant="outline">Inactivo</Badge>
                        )}
                    </div>
                    <p className="text-sm text-muted-foreground">
                        <span className="font-mono">
                            {vehicle.plate_number ?? 'Sin placas'}
                        </span>
                        {vehicle.current_km !== null &&
                            ` · Último kilometraje: ${formatKm(vehicle.current_km)}`}
                    </p>
                </div>
            </div>
            <PageTabs
                label={`Expediente de ${vehicle.model}`}
                tabs={[
                    {
                        title: 'Mantenimiento',
                        href: maintenances(vehicle.id),
                        icon: Wrench,
                        warnings: vehicle.service_warnings_count,
                    },
                    {
                        title: 'Inventario',
                        href: items(vehicle.id),
                        icon: Package,
                        warnings: vehicle.items_to_replace_count,
                    },
                    {
                        title: 'Revisiones',
                        href: inspections(vehicle.id),
                        icon: ClipboardCheck,
                    },
                ]}
            />
        </header>
    );
}
