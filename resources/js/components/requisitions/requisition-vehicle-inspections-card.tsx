import {
    CarFront,
    CircleCheck,
    CircleDashed,
    ClipboardCheck,
    TriangleAlert,
} from 'lucide-react';
import { useState } from 'react';
import {
    VehicleInspectionDialog,
    vehicleName,
} from '@/components/requisitions/vehicle-inspection-dialog';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import type {
    RequisitionVehicleInspection,
    VehicleInspectionOptions,
} from '@/types';

const inspectedAtFormatter = new Intl.DateTimeFormat('es-MX', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

/**
 * The check of each vehicle the trip uses (docs/reglas-de-negocio.md#revisión-del-vehículo). It never blocks the
 * requisition; the points that need attention are listed here so whoever authorizes sees them.
 */
export function RequisitionVehicleInspectionsCard({
    requisitionId,
    entries,
    options,
    canInspect,
}: {
    requisitionId: number;
    entries: RequisitionVehicleInspection[];
    options: VehicleInspectionOptions;
    canInspect: boolean;
}) {
    const [openVehicleId, setOpenVehicleId] = useState<number | null>(null);
    const openEntry = entries.find(
        (entry) => entry.vehicle.id === openVehicleId,
    );
    const attentionCount = entries.reduce(
        (total, entry) => total + (entry.inspection?.attention_count ?? 0),
        0,
    );
    const labels = new Map(
        options.checkPoints.map((point) => [point.value, point.label]),
    );

    return (
        <Card
            className={cn(
                attentionCount > 0 && 'border-amber-500/50 bg-amber-500/5',
            )}
        >
            <CardHeader className="flex-row flex-wrap items-center justify-between gap-3">
                <h3 className="flex items-center gap-2 font-semibold">
                    <ClipboardCheck className="size-5 text-muted-foreground" />
                    Revisión del vehículo
                </h3>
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
                        const attentionItems =
                            inspection?.items.filter(
                                (item) => item.result === 'needs_attention',
                            ) ?? [];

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
                                            <InspectionStatus entry={entry} />
                                        </div>
                                    </div>

                                    {(canInspect || inspection) && (
                                        <Button
                                            type="button"
                                            variant={
                                                canInspect && !inspection
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                            size="sm"
                                            onClick={() =>
                                                setOpenVehicleId(
                                                    entry.vehicle.id,
                                                )
                                            }
                                            aria-haspopup="dialog"
                                        >
                                            <ClipboardCheck />
                                            {!canInspect
                                                ? 'Ver revisión'
                                                : inspection
                                                  ? 'Revisar de nuevo'
                                                  : 'Llenar revisión'}
                                        </Button>
                                    )}
                                </div>

                                {attentionItems.length > 0 && (
                                    <ul className="grid gap-1.5 border-t pt-3 text-sm">
                                        {attentionItems.map((item) => (
                                            <li
                                                key={item.id}
                                                className="flex gap-2"
                                            >
                                                <TriangleAlert className="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400" />
                                                <span>
                                                    <span className="font-medium">
                                                        {labels.get(
                                                            item.check_point,
                                                        ) ?? item.check_point}
                                                    </span>
                                                    {item.comment && (
                                                        <span className="text-muted-foreground">
                                                            : {item.comment}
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

            {openEntry && (
                <VehicleInspectionDialog
                    open={openVehicleId !== null}
                    onOpenChange={(open) => {
                        if (!open) {
                            setOpenVehicleId(null);
                        }
                    }}
                    requisitionId={requisitionId}
                    entry={openEntry}
                    options={options}
                    readOnly={!canInspect}
                />
            )}
        </Card>
    );
}

function InspectionStatus({ entry }: { entry: RequisitionVehicleInspection }) {
    const inspection = entry.inspection;

    if (!inspection) {
        return (
            <p className="flex items-center gap-1.5 text-muted-foreground">
                <CircleDashed className="size-3.5" />
                Sin revisar
            </p>
        );
    }

    const inspectedAt = inspectedAtFormatter.format(
        new Date(inspection.inspected_at),
    );
    const by = inspection.inspector ? ` por ${inspection.inspector}` : '';

    if (inspection.attention_count === 0) {
        return (
            <p className="flex items-center gap-1.5 text-emerald-700 dark:text-emerald-400">
                <CircleCheck className="size-3.5 shrink-0" />
                Sin observaciones · {inspectedAt}
                {by}
            </p>
        );
    }

    return (
        <p className="flex items-center gap-1.5 text-amber-700 dark:text-amber-300">
            <TriangleAlert className="size-3.5 shrink-0" />
            Revisado el {inspectedAt}
            {by}
        </p>
    );
}
