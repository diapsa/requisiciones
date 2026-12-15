import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { ClipboardCheck, TriangleAlert } from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
import { Pagination } from '@/components/pagination';
import { formatKm } from '@/components/requisitions/vehicle-inspection-dialog';
import { SectionHeading } from '@/components/section-heading';
import { Badge } from '@/components/ui/badge';
import { VehicleHeader } from '@/components/vehicles/vehicle-header';
import { formatDate } from '@/lib/catalogs';
import { show as showRequisition } from '@/routes/requisitions';
import { index as vehiclesIndex } from '@/routes/vehicles';
import { index } from '@/routes/vehicles/inspections';
import type { Paginated, VehicleHeading } from '@/types';

type InspectionRecord = {
    id: number;
    requisition_id: number;
    number: string | null;
    service_description: string | null;
    inspector: string | null;
    inspected_on: string;
    departure_km: number | null;
    arrival_km: number | null;
    distance_km: number | null;
    arrival_damage: string | null;
    attention: { id: string; label: string; comment: string | null }[];
};

/**
 * Every checklist filled in for one vehicle, so whoever looks after it sees how it has been found trip after trip.
 */
export default function VehicleInspections({
    vehicle,
    inspections,
}: {
    vehicle: VehicleHeading;
    inspections: Paginated<InspectionRecord>;
}) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Vehículos', href: vehiclesIndex() },
            { title: vehicle.model, href: index(vehicle.id) },
        ],
    });

    return (
        <>
            <Head title={`Revisiones de ${vehicle.model}`} />

            <div className="flex h-full flex-1 flex-col gap-8 p-4 md:p-6">
                <VehicleHeader vehicle={vehicle} />

                <section
                    aria-labelledby="inspections-title"
                    className="grid gap-3"
                >
                    <SectionHeading
                        id="inspections-title"
                        title="Cómo se encontró en cada viaje"
                    />
                    {inspections.data.length === 0 ? (
                        <EmptyState
                            icon={ClipboardCheck}
                            title="Todavía no hay revisiones"
                            description="Aquí verás la revisión de cada viaje en cuanto el responsable la llene en su requisición."
                        />
                    ) : (
                        <ul className="grid gap-3">
                            {inspections.data.map((inspection) => (
                                <InspectionItem
                                    key={inspection.id}
                                    inspection={inspection}
                                />
                            ))}
                        </ul>
                    )}
                    <Pagination
                        label="Páginas de revisiones"
                        page={inspections}
                    />
                </section>
            </div>
        </>
    );
}

function InspectionItem({ inspection }: { inspection: InspectionRecord }) {
    const hasFindings =
        inspection.attention.length > 0 || inspection.arrival_damage !== null;

    return (
        <li className="grid gap-3 rounded-xl border bg-card p-4 text-sm">
            <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                <span className="font-semibold">
                    {formatDate(inspection.inspected_on)}
                </span>
                <Link
                    href={showRequisition(inspection.requisition_id)}
                    className="font-mono font-medium underline underline-offset-4"
                >
                    {inspection.number ?? 'Sin folio'}
                </Link>
                <Badge variant={hasFindings ? 'outline' : 'secondary'}>
                    {hasFindings ? 'Con observaciones' : 'Sin observaciones'}
                </Badge>
            </div>

            {inspection.service_description && (
                <p className="wrap-anywhere text-muted-foreground">
                    {inspection.service_description}
                </p>
            )}

            <dl className="grid grid-cols-2 gap-x-6 gap-y-2 sm:grid-cols-4">
                <Detail label="Revisó" value={inspection.inspector} />
                <Detail
                    label="Salida"
                    value={formatKm(inspection.departure_km)}
                    isNumber
                />
                <Detail
                    label="Regreso"
                    value={
                        inspection.arrival_km === null
                            ? 'Sin registrar'
                            : formatKm(inspection.arrival_km)
                    }
                    isNumber
                />
                <Detail
                    label="Recorrido"
                    value={formatKm(inspection.distance_km)}
                    isNumber
                />
            </dl>

            {hasFindings && (
                <ul className="grid gap-1.5 border-t pt-3">
                    {inspection.attention.map((item) => (
                        <Finding
                            key={item.id}
                            title={item.label}
                            comment={item.comment}
                        />
                    ))}
                    {inspection.arrival_damage !== null && (
                        <Finding
                            title="Daños al regresar"
                            comment={inspection.arrival_damage}
                        />
                    )}
                </ul>
            )}
        </li>
    );
}

function Detail({
    label,
    value,
    isNumber = false,
}: {
    label: string;
    value: string | null;
    isNumber?: boolean;
}) {
    return (
        <div className="grid min-w-0 gap-0.5">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className={isNumber ? 'tabular-nums' : 'wrap-anywhere'}>
                {value}
            </dd>
        </div>
    );
}

function Finding({
    title,
    comment,
}: {
    title: string;
    comment: string | null;
}) {
    return (
        <li className="flex gap-2">
            <TriangleAlert
                aria-hidden="true"
                className="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400"
            />
            <span className="wrap-anywhere">
                <span className="font-medium">{title}</span>
                {comment && (
                    <span className="text-muted-foreground">: {comment}</span>
                )}
            </span>
        </li>
    );
}
