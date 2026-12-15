import { Form } from '@inertiajs/react';
import {
    CarFront,
    CircleCheck,
    CircleDashed,
    ClipboardCheck,
    Clock,
    Flag,
    MapPin,
    TriangleAlert,
    UserRoundCheck,
} from 'lucide-react';
import { useId, useState } from 'react';
import { update as reassign } from '@/actions/App/Http/Controllers/VehicleInspectionAssignmentController';
import { store as assign } from '@/actions/App/Http/Controllers/VehicleInspectionController';
import { BookingNotes } from '@/components/booking-notes';
import InputError from '@/components/input-error';
import { VehicleArrivalDialog } from '@/components/requisitions/vehicle-arrival-dialog';
import { VehicleDestinationDialog } from '@/components/requisitions/vehicle-destination-dialog';
import {
    TripReadings,
    VehicleInspectionDialog,
    vehicleName,
} from '@/components/requisitions/vehicle-inspection-dialog';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { cn } from '@/lib/utils';
import type {
    RequisitionVehicleInspection,
    TripDates,
    VehicleInspectionDetail,
    VehicleInspectionOptions,
    VehicleOption,
} from '@/types';

const inspectedAtFormatter = new Intl.DateTimeFormat('es-MX', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

/**
 * The reading of the destination that comes next.
 */
function destinationAction(inspection: VehicleInspectionDetail): string {
    if (inspection.destination_arrival_km === null) {
        return 'Registrar llegada al destino';
    }

    return inspection.destination_departure_km === null
        ? 'Registrar salida del destino'
        : 'Corregir destino';
}

/**
 * The points that need attention and the articles that are broken or missing.
 */
function findingsOf(
    inspection: VehicleInspectionDetail,
    labels: Map<string, string>,
): { key: string; label: string; comment: string | null }[] {
    return [
        ...inspection.items
            .filter((item) => item.result === 'needs_attention')
            .map((item) => ({
                key: `point-${item.id}`,
                label: labels.get(item.check_point) ?? item.check_point,
                comment: item.comment,
            })),
        ...inspection.articles
            .filter((article) => article.problem !== null)
            .map((article) => ({
                key: `article-${article.id}`,
                label: `${article.name} (${article.problem})`,
                comment: article.problem_comment,
            })),
    ];
}

/**
 * The check of each vehicle the trip uses (docs/reglas-de-negocio.md#revisión-del-vehículo). The requester names who
 * checks it; that person fills in the checklist. It never blocks the requisition; the points that need attention are
 * listed here so whoever authorizes sees them.
 */
export function RequisitionVehicleInspectionsCard({
    requisitionId,
    trip,
    entries,
    vehicles,
    options,
    canAssign,
}: {
    requisitionId: number;
    trip: TripDates;
    entries: RequisitionVehicleInspection[];
    /** The vehicles with the other trips that have them occupied; empty once the requisition is sent. */
    vehicles: VehicleOption[];
    options: VehicleInspectionOptions;
    canAssign: boolean;
}) {
    const [openInspectionId, setOpenInspectionId] = useState<number | null>(
        null,
    );
    const [arrivalInspectionId, setArrivalInspectionId] = useState<
        number | null
    >(null);
    const [destinationInspectionId, setDestinationInspectionId] = useState<
        number | null
    >(null);
    const openEntry = entries.find(
        (entry) => entry.inspection?.id === openInspectionId,
    );
    const arrivalEntry = entries.find(
        (entry) => entry.inspection?.id === arrivalInspectionId,
    );
    const destinationEntry = entries.find(
        (entry) => entry.inspection?.id === destinationInspectionId,
    );
    const attentionCount = entries.reduce(
        (total, entry) => total + (entry.inspection?.attention_count ?? 0),
        0,
    );
    const hasDamage = entries.some(
        (entry) => (entry.inspection?.arrival_damage ?? null) !== null,
    );
    const labels = new Map(
        options.checkPoints.map((point) => [
            point.value,
            point.is_carried ? `${point.label} (falta)` : point.label,
        ]),
    );

    return (
        <Card
            className={cn(
                (attentionCount > 0 || hasDamage) &&
                    'border-amber-500/50 bg-amber-500/5',
            )}
        >
            <CardHeader className="flex-row flex-wrap items-center justify-between gap-3">
                <h2 className="flex items-center gap-2 font-semibold">
                    <ClipboardCheck className="size-5 text-muted-foreground" />
                    Revisión del vehículo
                </h2>
                {attentionCount > 0 && (
                    <span className="inline-flex items-center gap-1.5 text-sm font-medium text-amber-700 dark:text-amber-300">
                        <TriangleAlert className="size-4" />
                        {attentionCount === 1
                            ? '1 punto requiere atención'
                            : `${attentionCount} puntos requieren atención`}
                    </span>
                )}
            </CardHeader>
            <CardContent>
                <ul className="grid gap-3">
                    {entries.map((entry) => {
                        const inspection = entry.inspection;
                        const findings = inspection
                            ? findingsOf(inspection, labels)
                            : [];

                        return (
                            <li
                                key={entry.vehicle.id}
                                className="grid gap-3 rounded-lg border bg-background p-4"
                            >
                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <div className="flex min-w-0 items-start gap-3">
                                        <CarFront className="mt-0.5 size-5 shrink-0 text-muted-foreground" />
                                        <div className="grid gap-0.5 text-sm">
                                            <p className="font-medium wrap-anywhere">
                                                {vehicleName(entry.vehicle)}
                                            </p>
                                            <InspectionStatus
                                                inspection={inspection}
                                            />
                                        </div>
                                    </div>

                                    <div className="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:flex-wrap">
                                        {inspection?.can_record_arrival && (
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                className="h-10 sm:h-8"
                                                onClick={() =>
                                                    setDestinationInspectionId(
                                                        inspection.id,
                                                    )
                                                }
                                                aria-haspopup="dialog"
                                            >
                                                <MapPin />
                                                {destinationAction(inspection)}
                                            </Button>
                                        )}
                                        {inspection?.can_record_arrival && (
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                className="h-10 sm:h-8"
                                                onClick={() =>
                                                    setArrivalInspectionId(
                                                        inspection.id,
                                                    )
                                                }
                                                aria-haspopup="dialog"
                                            >
                                                <Flag />
                                                {inspection.arrival_km === null
                                                    ? 'Registrar regreso'
                                                    : 'Corregir regreso'}
                                            </Button>
                                        )}
                                        {inspection &&
                                            (inspection.can_fill ||
                                                inspection.inspected_at) && (
                                                <Button
                                                    className="h-10 sm:h-8"
                                                    type="button"
                                                    variant={
                                                        inspection.can_fill &&
                                                        !inspection.inspected_at
                                                            ? 'default'
                                                            : 'outline'
                                                    }
                                                    size="sm"
                                                    onClick={() =>
                                                        setOpenInspectionId(
                                                            inspection.id,
                                                        )
                                                    }
                                                    aria-haspopup="dialog"
                                                >
                                                    <ClipboardCheck />
                                                    {!inspection.can_fill
                                                        ? 'Ver revisión'
                                                        : inspection.inspected_at
                                                          ? 'Revisar de nuevo'
                                                          : 'Llenar revisión'}
                                                </Button>
                                            )}
                                    </div>
                                </div>

                                <BookingNotes
                                    bookings={
                                        vehicles.find(
                                            ({ id }) => id === entry.vehicle.id,
                                        )?.bookings ?? []
                                    }
                                    trip={trip}
                                />

                                {inspection?.inspected_at && (
                                    <TripReadings
                                        requisitionId={requisitionId}
                                        inspection={inspection}
                                        options={options}
                                    />
                                )}

                                {!inspection && canAssign && (
                                    <AssignInspectorForm
                                        form={assign.form(requisitionId)}
                                        vehicleId={entry.vehicle.id}
                                        inspectors={options.inspectors}
                                        submitLabel="Asignar"
                                    />
                                )}

                                {inspection?.can_reassign && (
                                    <AssignInspectorForm
                                        form={reassign.form({
                                            requisition: requisitionId,
                                            vehicleInspection: inspection.id,
                                        })}
                                        inspectors={options.inspectors}
                                        currentInspectorId={
                                            inspection.inspector_id
                                        }
                                        submitLabel="Cambiar responsable"
                                    />
                                )}

                                {findings.length > 0 && (
                                    <ul className="grid gap-1.5 border-t pt-3 text-sm">
                                        {findings.map((finding) => (
                                            <li
                                                key={finding.key}
                                                className="flex gap-2"
                                            >
                                                <TriangleAlert className="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400" />
                                                <span>
                                                    <span className="font-medium">
                                                        {finding.label}
                                                    </span>
                                                    {finding.comment && (
                                                        <span className="text-muted-foreground">
                                                            : {finding.comment}
                                                        </span>
                                                    )}
                                                </span>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </li>
                        );
                    })}
                </ul>
            </CardContent>

            {openEntry?.inspection && (
                <VehicleInspectionDialog
                    open={openInspectionId !== null}
                    onOpenChange={(open) => {
                        if (!open) {
                            setOpenInspectionId(null);
                        }
                    }}
                    requisitionId={requisitionId}
                    entry={{ ...openEntry, inspection: openEntry.inspection }}
                    options={options}
                    readOnly={!openEntry.inspection.can_fill}
                />
            )}

            {destinationEntry?.inspection && (
                <VehicleDestinationDialog
                    key={`destination-${destinationEntry.inspection.id}`}
                    open={destinationInspectionId !== null}
                    onOpenChange={(open) => {
                        if (!open) {
                            setDestinationInspectionId(null);
                        }
                    }}
                    requisitionId={requisitionId}
                    vehicle={destinationEntry.vehicle}
                    inspection={destinationEntry.inspection}
                />
            )}

            {arrivalEntry?.inspection && (
                <VehicleArrivalDialog
                    key={arrivalEntry.inspection.id}
                    open={arrivalInspectionId !== null}
                    onOpenChange={(open) => {
                        if (!open) {
                            setArrivalInspectionId(null);
                        }
                    }}
                    requisitionId={requisitionId}
                    vehicle={arrivalEntry.vehicle}
                    inspection={arrivalEntry.inspection}
                    fuelLevels={options.fuelLevels}
                />
            )}
        </Card>
    );
}

/**
 * Pick who checks the vehicle from the active users. A new assignment also sends the vehicle.
 */
function AssignInspectorForm({
    form,
    vehicleId,
    inspectors,
    currentInspectorId,
    submitLabel,
}: {
    form: {
        action: string;
        method: 'get' | 'post' | 'put' | 'patch' | 'delete';
    };
    vehicleId?: number;
    inspectors: VehicleInspectionOptions['inspectors'];
    currentInspectorId?: number;
    submitLabel: string;
}) {
    const [inspectorId, setInspectorId] = useState(
        currentInspectorId ? String(currentInspectorId) : '',
    );
    const selectId = useId();
    const isUnchanged = inspectorId === String(currentInspectorId ?? '');

    return (
        <Form {...form} options={{ preserveScroll: true }}>
            {({ processing, errors }) => (
                <div className="grid gap-1.5 border-t pt-3">
                    <label
                        htmlFor={selectId}
                        className="text-xs font-medium text-muted-foreground"
                    >
                        {currentInspectorId
                            ? 'Responsable de la revisión'
                            : 'Elige quién va a revisar el vehículo'}
                    </label>
                    <div className="flex flex-col gap-2 sm:flex-row">
                        {vehicleId !== undefined && (
                            <input
                                type="hidden"
                                name="vehicle_id"
                                value={vehicleId}
                            />
                        )}
                        <Select
                            name="inspector_id"
                            value={inspectorId}
                            onValueChange={setInspectorId}
                            required
                            disabled={processing}
                        >
                            <SelectTrigger
                                id={selectId}
                                className="w-full sm:max-w-xs"
                                aria-invalid={Boolean(errors.inspector_id)}
                            >
                                <SelectValue placeholder="Elige a un usuario" />
                            </SelectTrigger>
                            <SelectContent>
                                {inspectors.map((inspector) => (
                                    <SelectItem
                                        key={inspector.id}
                                        value={String(inspector.id)}
                                    >
                                        {inspector.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <Button
                            type="submit"
                            variant={currentInspectorId ? 'outline' : 'default'}
                            size="sm"
                            className="h-9"
                            disabled={
                                processing || inspectorId === '' || isUnchanged
                            }
                        >
                            <UserRoundCheck />
                            {submitLabel}
                        </Button>
                    </div>
                    <InputError
                        message={
                            errors.inspector_id ??
                            errors.vehicle_id ??
                            errors.requisition
                        }
                    />
                </div>
            )}
        </Form>
    );
}

function InspectionStatus({
    inspection,
}: {
    inspection: VehicleInspectionDetail | null;
}) {
    if (!inspection) {
        return (
            <p className="flex items-center gap-1.5 text-muted-foreground">
                <CircleDashed className="size-3.5 shrink-0" />
                Sin responsable de revisión
            </p>
        );
    }

    const by = inspection.inspector ?? 'el responsable';

    if (!inspection.inspected_at) {
        return (
            <p className="flex items-center gap-1.5 text-muted-foreground">
                <Clock className="size-3.5 shrink-0" />
                Pendiente · a cargo de {by}
            </p>
        );
    }

    const inspectedAt = inspectedAtFormatter.format(
        new Date(inspection.inspected_at),
    );

    if (inspection.attention_count === 0) {
        return (
            <p className="flex items-center gap-1.5 text-emerald-700 dark:text-emerald-400">
                <CircleCheck className="size-3.5 shrink-0" />
                Sin observaciones · {by}, {inspectedAt}
            </p>
        );
    }

    return (
        <p className="flex items-center gap-1.5 text-amber-700 dark:text-amber-300">
            <TriangleAlert className="size-3.5 shrink-0" />
            Revisado por {by}, {inspectedAt}
        </p>
    );
}
