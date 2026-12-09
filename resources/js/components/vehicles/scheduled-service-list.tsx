import { Pencil, Wrench } from 'lucide-react';
import { destroy } from '@/actions/App/Http/Controllers/ScheduledServiceController';
import { DeleteCatalogItemDialog } from '@/components/delete-catalog-item-dialog';
import { formatKm } from '@/components/requisitions/vehicle-inspection-dialog';
import { Button } from '@/components/ui/button';
import { describeDue } from '@/components/vehicles/service-warnings';
import { formatDate } from '@/lib/catalogs';
import { cn } from '@/lib/utils';
import type { ScheduledService } from '@/types';

const statusTones = {
    on_time: 'text-muted-foreground',
    soon: 'font-medium text-amber-700 dark:text-amber-300',
    overdue: 'font-medium text-destructive-foreground',
};

/**
 * "10,000 km o 6 meses", from the parts that are set.
 */
function joinParts(...parts: (string | number | null)[]): string {
    return parts.filter(Boolean).join(' o ');
}

/**
 * The scheduled services of a vehicle: how often, when it was last done and when it is due. «Registrar» opens the
 * maintenance form with the service already checked.
 */
export function ScheduledServiceList({
    vehicleId,
    services,
    onRegister,
    onEdit,
}: {
    vehicleId: number;
    services: ScheduledService[];
    onRegister: (serviceId: number) => void;
    onEdit: (serviceId: number) => void;
}) {
    return (
        <ul
            aria-label="Servicios programados"
            className="divide-y rounded-xl border bg-card"
        >
            {services.map((service) => (
                <li
                    key={service.id}
                    className="flex flex-col gap-3 p-4 text-sm sm:flex-row sm:items-center sm:gap-6"
                >
                    <div className="grid min-w-0 flex-1 gap-0.5">
                        <p className="font-semibold wrap-anywhere">
                            {service.name}
                        </p>
                        <p className="text-muted-foreground">
                            Cada{' '}
                            {joinParts(
                                service.interval_km &&
                                    formatKm(service.interval_km),
                                service.interval_months === 1
                                    ? '1 mes'
                                    : service.interval_months &&
                                          `${service.interval_months} meses`,
                            )}{' '}
                            · último el {formatDate(service.last_on)} con{' '}
                            {formatKm(service.last_km)}
                        </p>
                    </div>
                    <div className="grid gap-0.5 sm:text-right">
                        <p className="font-medium tabular-nums">
                            Le toca:{' '}
                            {joinParts(
                                service.due_km && formatKm(service.due_km),
                                service.due_on && formatDate(service.due_on),
                            )}
                        </p>
                        <p
                            className={cn(
                                'first-letter:uppercase',
                                statusTones[service.status],
                            )}
                        >
                            {describeDue(service)}
                        </p>
                    </div>
                    <div className="flex shrink-0 items-center gap-1">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            className="mr-auto"
                            onClick={() => onRegister(service.id)}
                            aria-haspopup="dialog"
                        >
                            <Wrench />
                            Registrar
                            <span className="sr-only"> {service.name}</span>
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            onClick={() => onEdit(service.id)}
                            aria-haspopup="dialog"
                        >
                            <Pencil />
                            <span className="sr-only">
                                Editar {service.name}
                            </span>
                        </Button>
                        <DeleteCatalogItemDialog
                            itemName={service.name}
                            description="Dejará de avisar cuándo toca. Los mantenimientos ya registrados se quedan en el historial."
                            form={destroy.form({
                                vehicle: vehicleId,
                                scheduled_service: service.id,
                            })}
                        />
                    </div>
                </li>
            ))}
        </ul>
    );
}
