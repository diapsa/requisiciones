import { Link } from '@inertiajs/react';
import { ClipboardCheck, Wrench } from 'lucide-react';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';
import { index as inspections } from '@/routes/vehicles/inspections';
import { index as maintenances } from '@/routes/vehicles/maintenances';

/**
 * The two parts of a vehicle's record: what is done to it and how it was found on each trip.
 */
export function VehicleTabs({ vehicleId }: { vehicleId: number }) {
    const { isCurrentUrl } = useCurrentUrl();
    const tabs = [
        { title: 'Mantenimiento', href: maintenances(vehicleId), icon: Wrench },
        {
            title: 'Revisiones',
            href: inspections(vehicleId),
            icon: ClipboardCheck,
        },
    ];

    return (
        <nav
            aria-label="Expediente del vehículo"
            className="inline-flex self-start rounded-lg border bg-muted/50 p-1"
        >
            {tabs.map(({ title, href, icon: Icon }) => {
                const isCurrent = isCurrentUrl(href);

                return (
                    <Link
                        key={title}
                        href={href}
                        prefetch
                        aria-current={isCurrent ? 'page' : undefined}
                        className={cn(
                            'inline-flex items-center gap-2 rounded-md px-3 py-1.5 text-sm font-medium text-muted-foreground transition-colors outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring',
                            isCurrent &&
                                'bg-background text-foreground shadow-xs dark:bg-card',
                        )}
                    >
                        <Icon aria-hidden="true" className="size-4" />
                        {title}
                    </Link>
                );
            })}
        </nav>
    );
}
