import { Head, setLayoutProps } from '@inertiajs/react';
import { CalendarClock, FileText, Pencil, Plus, Wrench } from 'lucide-react';
import { useState } from 'react';
import { destroy } from '@/actions/App/Http/Controllers/VehicleMaintenanceController';
import { show as receipt } from '@/actions/App/Http/Controllers/VehicleMaintenanceReceiptController';
import { DeleteCatalogItemDialog } from '@/components/delete-catalog-item-dialog';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import {
    formatKm,
    vehicleName,
} from '@/components/requisitions/vehicle-inspection-dialog';
import { SectionHeading } from '@/components/section-heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { MaintenanceFormDialog } from '@/components/vehicles/maintenance-form-dialog';
import { ScheduledServiceFormDialog } from '@/components/vehicles/scheduled-service-form-dialog';
import { ScheduledServiceList } from '@/components/vehicles/scheduled-service-list';
import { VehicleTabs } from '@/components/vehicles/vehicle-tabs';
import { formatCurrency, formatDate } from '@/lib/catalogs';
import { index as vehiclesIndex } from '@/routes/vehicles';
import { index } from '@/routes/vehicles/maintenances';
import type { ScheduledService, VehicleMaintenance } from '@/types';

/**
 * The scheduled services of one vehicle, with when each one is due, and its maintenance history.
 */
export default function VehicleMaintenances({
    vehicle,
    services,
    maintenances,
    types,
}: {
    vehicle: {
        id: number;
        model: string;
        plate_number: string | null;
        current_km: number | null;
    };
    services: ScheduledService[];
    maintenances: VehicleMaintenance[];
    types: { value: string; label: string }[];
}) {
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [editingId, setEditingId] = useState<number | null>(null);
    const [doneServiceId, setDoneServiceId] = useState<number>();
    const [isServiceFormOpen, setIsServiceFormOpen] = useState(false);
    const [editingServiceId, setEditingServiceId] = useState<number | null>(
        null,
    );
    const name = vehicleName(vehicle);

    setLayoutProps({
        breadcrumbs: [
            { title: 'Vehículos', href: vehiclesIndex() },
            { title: vehicle.model, href: index(vehicle.id) },
        ],
    });

    function openForm(maintenanceId: number | null, serviceId?: number) {
        setEditingId(maintenanceId);
        setDoneServiceId(serviceId);
        setIsFormOpen(true);
    }

    function openServiceForm(serviceId: number | null) {
        setEditingServiceId(serviceId);
        setIsServiceFormOpen(true);
    }

    return (
        <>
            <Head title={`Mantenimientos de ${vehicle.model}`} />

            <div className="flex h-full flex-1 flex-col gap-8 p-4 md:p-6">
                <PageHeader
                    title="Mantenimientos"
                    description={`${name} · último kilometraje: ${formatKm(vehicle.current_km)}`}
                >
                    <Button type="button" onClick={() => openForm(null)}>
                        <Plus />
                        Registrar mantenimiento
                    </Button>
                </PageHeader>
                <VehicleTabs vehicleId={vehicle.id} />

                <section
                    aria-labelledby="scheduled-services-title"
                    className="grid gap-3"
                >
                    <SectionHeading
                        id="scheduled-services-title"
                        title="Servicios programados"
                    >
                        {services.length > 0 && (
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => openServiceForm(null)}
                            >
                                <CalendarClock />
                                Programar servicio
                            </Button>
                        )}
                    </SectionHeading>
                    {services.length === 0 ? (
                        <EmptyState
                            icon={CalendarClock}
                            title="Todavía no hay servicios programados"
                            description="Di cada cuántos kilómetros o meses le toca el aceite, los frenos o las llantas, y el sistema te avisa cuando se acerque."
                        >
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => openServiceForm(null)}
                            >
                                <CalendarClock />
                                Programar servicio
                            </Button>
                        </EmptyState>
                    ) : (
                        <ScheduledServiceList
                            vehicleId={vehicle.id}
                            services={services}
                            onRegister={(serviceId) =>
                                openForm(null, serviceId)
                            }
                            onEdit={openServiceForm}
                        />
                    )}
                </section>

                <section
                    aria-labelledby="maintenance-history-title"
                    className="grid gap-3"
                >
                    <SectionHeading
                        id="maintenance-history-title"
                        title="Historial"
                    />
                    {maintenances.length === 0 ? (
                        <EmptyState
                            icon={Wrench}
                            title="Todavía no hay mantenimientos"
                            description="Aquí verás lo que se le ha hecho al vehículo, con su taller, costo y comprobante."
                        />
                    ) : (
                        <ul className="grid gap-3">
                            {maintenances.map((maintenance) => (
                                <li
                                    key={maintenance.id}
                                    className="flex items-start gap-4 rounded-xl border bg-card p-4"
                                >
                                    <div className="grid min-w-0 flex-1 gap-2 text-sm">
                                        <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                                            <span className="font-semibold">
                                                {formatDate(
                                                    maintenance.performed_on,
                                                )}
                                            </span>
                                            <Badge variant="secondary">
                                                {maintenance.type_label}
                                            </Badge>
                                            <span className="text-muted-foreground tabular-nums">
                                                {formatKm(
                                                    maintenance.odometer_km,
                                                )}
                                            </span>
                                            {maintenance.cost !== null && (
                                                <span className="font-medium tabular-nums">
                                                    {formatCurrency(
                                                        maintenance.cost,
                                                    )}
                                                </span>
                                            )}
                                        </div>
                                        {maintenance.services.length > 0 && (
                                            <p className="font-medium wrap-anywhere">
                                                {maintenance.services
                                                    .map(
                                                        (service) =>
                                                            service.name,
                                                    )
                                                    .join(' · ')}
                                            </p>
                                        )}
                                        <p className="wrap-anywhere whitespace-pre-line">
                                            {maintenance.description}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {[
                                                maintenance.workshop,
                                                maintenance.registered_by &&
                                                    `Registró ${maintenance.registered_by}`,
                                            ]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </p>
                                        {maintenance.has_receipt && (
                                            <a
                                                href={receipt.url({
                                                    vehicle: vehicle.id,
                                                    maintenance: maintenance.id,
                                                })}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="inline-flex items-center gap-1.5 justify-self-start font-medium underline underline-offset-4"
                                            >
                                                <FileText className="size-4" />
                                                Ver comprobante
                                            </a>
                                        )}
                                    </div>
                                    <div className="flex shrink-0 gap-1">
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            onClick={() =>
                                                openForm(maintenance.id)
                                            }
                                            aria-haspopup="dialog"
                                        >
                                            <Pencil />
                                            <span className="sr-only">
                                                Editar mantenimiento del{' '}
                                                {formatDate(
                                                    maintenance.performed_on,
                                                )}
                                            </span>
                                        </Button>
                                        <DeleteCatalogItemDialog
                                            itemName={`Mantenimiento del ${formatDate(maintenance.performed_on)}`}
                                            description="Se borrará del historial junto con su comprobante. Esta acción no se puede deshacer."
                                            form={destroy.form({
                                                vehicle: vehicle.id,
                                                maintenance: maintenance.id,
                                            })}
                                        />
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>

            <MaintenanceFormDialog
                key={editingId ?? `create-${doneServiceId}`}
                open={isFormOpen}
                onOpenChange={setIsFormOpen}
                vehicleId={vehicle.id}
                vehicleName={name}
                maintenance={maintenances.find(({ id }) => id === editingId)}
                services={services}
                initialServiceId={doneServiceId}
                types={types}
            />
            <ScheduledServiceFormDialog
                key={`service-${editingServiceId}`}
                open={isServiceFormOpen}
                onOpenChange={setIsServiceFormOpen}
                vehicleId={vehicle.id}
                vehicleName={name}
                currentKm={vehicle.current_km}
                service={services.find(({ id }) => id === editingServiceId)}
            />
        </>
    );
}
