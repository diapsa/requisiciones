import { Form } from '@inertiajs/react';
import {
    Camera,
    CarFront,
    CheckCheck,
    ClipboardCheck,
    ImageIcon,
    MessageSquarePlus,
    TriangleAlert,
} from 'lucide-react';
import { useState } from 'react';
import { show as photo } from '@/actions/App/Http/Controllers/VehicleInspectionPhotoController';
import {
    store,
    update,
} from '@/actions/App/Http/Controllers/VehicleInspectionController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import type {
    InspectionResult,
    RequisitionVehicleInspection,
    VehicleInspectionDetail,
    VehicleInspectionItem,
    VehicleInspectionOptions,
} from '@/types';

const acceptedPhotoTypes = 'image/jpeg,image/png,image/webp';

const textareaClassName =
    'flex min-h-16 w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 md:text-sm dark:aria-invalid:ring-destructive/40';

/**
 * How each result looks when it is chosen, so a point that needs attention stands out.
 */
export const resultTones: Record<InspectionResult, string> = {
    ok: 'border-emerald-600 bg-emerald-600/10 text-emerald-700 dark:border-emerald-400 dark:text-emerald-300',
    needs_attention:
        'border-amber-600 bg-amber-500/15 text-amber-800 dark:border-amber-400 dark:text-amber-300',
    not_applicable: 'border-foreground/40 bg-muted text-foreground',
};

/**
 * "Nissan Versa · ABC-123" or just the model when it has no plates.
 */
export function vehicleName(
    vehicle: RequisitionVehicleInspection['vehicle'],
): string {
    return vehicle.plate_number
        ? `${vehicle.model} · ${vehicle.plate_number}`
        : vehicle.model;
}

/**
 * The 17-point checklist of a vehicle before the trip. The requester fills it in or checks the vehicle again;
 * whoever else can see the requisition opens it read-only. A point that needs attention only warns.
 */
export function VehicleInspectionDialog({
    open,
    onOpenChange,
    requisitionId,
    entry,
    options,
    readOnly,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    requisitionId: number;
    entry: RequisitionVehicleInspection;
    options: VehicleInspectionOptions;
    readOnly: boolean;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="gap-0 overflow-hidden p-0 sm:max-w-2xl">
                <DialogHeader className="flex-row items-center gap-4 border-b px-6 py-5 text-left">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-orange/15 text-brand-navy dark:text-brand-orange">
                        <ClipboardCheck className="size-5" />
                    </span>
                    <div className="grid gap-1">
                        <DialogTitle>Revisión del vehículo</DialogTitle>
                        <DialogDescription className="flex items-center gap-1.5">
                            <CarFront className="size-4 shrink-0" />
                            {vehicleName(entry.vehicle)}
                        </DialogDescription>
                    </div>
                </DialogHeader>

                {readOnly && entry.inspection ? (
                    <InspectionSummary
                        requisitionId={requisitionId}
                        inspection={entry.inspection}
                        options={options}
                        onClose={() => onOpenChange(false)}
                    />
                ) : (
                    <InspectionForm
                        key={entry.inspection?.inspected_at ?? 'new'}
                        requisitionId={requisitionId}
                        entry={entry}
                        options={options}
                        onCancel={() => onOpenChange(false)}
                        onSaved={() => onOpenChange(false)}
                    />
                )}
            </DialogContent>
        </Dialog>
    );
}

function InspectionForm({
    requisitionId,
    entry,
    options,
    onCancel,
    onSaved,
}: {
    requisitionId: number;
    entry: RequisitionVehicleInspection;
    options: VehicleInspectionOptions;
    onCancel: () => void;
    onSaved: () => void;
}) {
    const inspection = entry.inspection;
    const savedItems = new Map(
        (inspection?.items ?? []).map((item) => [item.check_point, item]),
    );
    const [results, setResults] = useState<
        Partial<Record<string, InspectionResult>>
    >(() =>
        Object.fromEntries(
            (inspection?.items ?? []).map((item) => [
                item.check_point,
                item.result,
            ]),
        ),
    );
    const checkedCount = options.checkPoints.filter(
        (point) => results[point.value] !== undefined,
    ).length;
    const pendingCount = options.checkPoints.length - checkedCount;

    function markPendingAsOk() {
        setResults((current) => ({
            ...Object.fromEntries(
                options.checkPoints.map((point) => [point.value, 'ok']),
            ),
            ...current,
        }));
    }

    return (
        <Form
            {...(inspection
                ? update.form({
                      requisition: requisitionId,
                      vehicleInspection: inspection.id,
                  })
                : store.form(requisitionId))}
            options={{ preserveScroll: true }}
            onSuccess={onSaved}
        >
            {({ processing, errors, progress }) => (
                <>
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b bg-muted/40 px-6 py-3">
                        <p className="text-sm">
                            <span className="font-semibold tabular-nums">
                                {checkedCount} de {options.checkPoints.length}
                            </span>{' '}
                            <span className="text-muted-foreground">
                                puntos revisados
                            </span>
                        </p>
                        {pendingCount > 0 && (
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={markPendingAsOk}
                                disabled={processing}
                            >
                                <CheckCheck />
                                Marcar pendientes como Bien
                            </Button>
                        )}
                    </div>

                    <div className="scrollbar-subtle grid max-h-[calc(100dvh-17rem)] gap-5 overflow-y-auto px-6 py-5">
                        {(errors.requisition || errors.vehicle_id) && (
                            <p className="flex gap-2 rounded-lg border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive">
                                <TriangleAlert className="mt-0.5 size-4 shrink-0" />
                                {errors.requisition ?? errors.vehicle_id}
                            </p>
                        )}

                        {!inspection && (
                            <input
                                type="hidden"
                                name="vehicle_id"
                                value={entry.vehicle.id}
                            />
                        )}

                        <ol className="grid gap-3">
                            {options.checkPoints.map((point, index) => (
                                <CheckPointField
                                    key={point.value}
                                    requisitionId={requisitionId}
                                    inspectionId={inspection?.id ?? null}
                                    number={index + 1}
                                    value={point.value}
                                    label={point.label}
                                    results={options.results}
                                    result={results[point.value]}
                                    onResultChange={(result) =>
                                        setResults((current) => ({
                                            ...current,
                                            [point.value]: result,
                                        }))
                                    }
                                    saved={savedItems.get(point.value)}
                                    errors={errors}
                                    disabled={processing}
                                />
                            ))}
                        </ol>

                        <div className="grid gap-2">
                            <Label htmlFor="inspection-notes">
                                Observaciones generales{' '}
                                <span className="font-normal text-muted-foreground">
                                    (opcional)
                                </span>
                            </Label>
                            <textarea
                                id="inspection-notes"
                                name="notes"
                                maxLength={1000}
                                defaultValue={inspection?.notes ?? ''}
                                placeholder="Kilometraje, nivel de gasolina o algo más que deba saberse"
                                disabled={processing}
                                aria-invalid={Boolean(errors.notes)}
                                className={textareaClassName}
                            />
                            <InputError message={errors.notes} />
                        </div>

                        {progress && (
                            <div
                                role="progressbar"
                                aria-label="Subiendo las fotos"
                                aria-valuemin={0}
                                aria-valuemax={100}
                                aria-valuenow={progress.percentage ?? 0}
                                className="h-1.5 overflow-hidden rounded-full bg-muted"
                            >
                                <div
                                    className="h-full bg-brand-orange transition-[width]"
                                    style={{
                                        width: `${progress.percentage ?? 0}%`,
                                    }}
                                />
                            </div>
                        )}
                    </div>

                    <div className="flex flex-col-reverse gap-3 border-t bg-muted/40 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <p className="text-xs text-muted-foreground">
                            Lo que requiere atención no impide el viaje: se le
                            avisa a quien autoriza.
                        </p>
                        <div className="flex flex-col-reverse gap-3 sm:flex-row">
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={onCancel}
                                disabled={processing}
                            >
                                Cancelar
                            </Button>
                            <Button type="submit" disabled={processing}>
                                Guardar revisión
                            </Button>
                        </div>
                    </div>
                </>
            )}
        </Form>
    );
}

/**
 * One point: the three results as a segmented choice and, when it needs attention or the requester asks for it,
 * a comment and a photo.
 */
function CheckPointField({
    requisitionId,
    inspectionId,
    number,
    value,
    label,
    results,
    result,
    onResultChange,
    saved,
    errors,
    disabled,
}: {
    requisitionId: number;
    inspectionId: number | null;
    number: number;
    value: string;
    label: string;
    results: VehicleInspectionOptions['results'];
    result: InspectionResult | undefined;
    onResultChange: (result: InspectionResult) => void;
    saved: VehicleInspectionItem | undefined;
    errors: Record<string, string>;
    disabled: boolean;
}) {
    const [wantsDetails, setWantsDetails] = useState(false);
    const [photoName, setPhotoName] = useState<string | null>(null);
    const needsAttention = result === 'needs_attention';
    const showDetails =
        needsAttention ||
        wantsDetails ||
        Boolean(saved?.comment) ||
        Boolean(saved?.has_photo);
    const field = `items[${value}]`;
    const errorKey = `items.${value}`;
    const resultError = errors[`${errorKey}.result`];
    const commentError = errors[`${errorKey}.comment`];
    const photoError = errors[`${errorKey}.photo`];

    return (
        <li
            className={cn(
                'grid gap-3 rounded-lg border p-3',
                needsAttention && 'border-amber-500/60 bg-amber-500/5',
                resultError && 'border-destructive',
            )}
        >
            <fieldset className="grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center">
                <legend className="sr-only">{label}</legend>
                <p className="text-sm font-medium" aria-hidden="true">
                    <span className="mr-1.5 text-muted-foreground tabular-nums">
                        {number}.
                    </span>
                    {label}
                </p>
                <div className="grid grid-cols-3 gap-1.5 sm:flex">
                    {results.map((option) => (
                        <label
                            key={option.value}
                            className={cn(
                                'flex cursor-pointer items-center justify-center rounded-md border px-2.5 py-1.5 text-center text-xs font-medium transition-colors focus-within:ring-[3px] focus-within:ring-ring/50 hover:bg-muted/60',
                                result === option.value &&
                                    resultTones[option.value],
                                disabled && 'pointer-events-none opacity-50',
                            )}
                        >
                            <input
                                type="radio"
                                name={`${field}[result]`}
                                value={option.value}
                                checked={result === option.value}
                                onChange={() => onResultChange(option.value)}
                                required
                                disabled={disabled}
                                className="sr-only"
                            />
                            {option.label}
                        </label>
                    ))}
                </div>
            </fieldset>
            <InputError message={resultError} />

            {showDetails ? (
                <div className="grid gap-3 sm:grid-cols-[minmax(0,1fr)_14rem]">
                    <div className="grid content-start gap-1.5">
                        <Label
                            htmlFor={`inspection-${value}-comment`}
                            className="text-xs"
                        >
                            {needsAttention
                                ? '¿Qué requiere atención?'
                                : 'Comentario (opcional)'}
                        </Label>
                        <textarea
                            id={`inspection-${value}-comment`}
                            name={`${field}[comment]`}
                            maxLength={500}
                            defaultValue={saved?.comment ?? ''}
                            required={needsAttention}
                            disabled={disabled}
                            aria-invalid={Boolean(commentError)}
                            className={textareaClassName}
                        />
                        <InputError message={commentError} />
                    </div>

                    <div className="grid content-start gap-1.5">
                        <span className="text-xs font-medium">
                            Foto (opcional)
                        </span>
                        <label
                            className={cn(
                                'flex cursor-pointer items-center gap-2 rounded-md border border-dashed px-3 py-2 text-xs transition-colors focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50 hover:bg-muted/50',
                                photoError && 'border-destructive',
                                disabled && 'pointer-events-none opacity-50',
                            )}
                        >
                            <Camera className="size-4 shrink-0 text-muted-foreground" />
                            <span className="min-w-0 flex-1 font-medium wrap-anywhere">
                                {photoName ??
                                    (saved?.has_photo
                                        ? 'Cambiar foto'
                                        : 'Tomar o elegir foto')}
                            </span>
                            <input
                                type="file"
                                name={`${field}[photo]`}
                                accept={acceptedPhotoTypes}
                                disabled={disabled}
                                onChange={(event) =>
                                    setPhotoName(
                                        event.target.files?.[0]?.name ?? null,
                                    )
                                }
                                aria-label={`Foto de ${label}`}
                                aria-invalid={Boolean(photoError)}
                                className="sr-only"
                            />
                        </label>
                        {saved?.has_photo && inspectionId !== null && (
                            <div className="flex flex-wrap items-center justify-between gap-2 text-xs">
                                <a
                                    href={photo.url({
                                        requisition: requisitionId,
                                        vehicleInspection: inspectionId,
                                        item: saved.id,
                                    })}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="inline-flex items-center gap-1 font-medium text-brand-navy underline-offset-4 hover:underline dark:text-brand-orange"
                                >
                                    <ImageIcon className="size-3.5" />
                                    Ver foto actual
                                </a>
                                {photoName === null && (
                                    <label className="flex items-center gap-1.5 text-muted-foreground">
                                        <input
                                            type="checkbox"
                                            name={`${field}[remove_photo]`}
                                            value="1"
                                            disabled={disabled}
                                            className="size-3.5 accent-current"
                                        />
                                        Quitar
                                    </label>
                                )}
                            </div>
                        )}
                        <InputError message={photoError} />
                    </div>
                </div>
            ) : (
                <button
                    type="button"
                    onClick={() => setWantsDetails(true)}
                    disabled={disabled}
                    className="inline-flex w-fit items-center gap-1.5 text-xs font-medium text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                >
                    <MessageSquarePlus className="size-3.5" />
                    Agregar comentario o foto
                </button>
            )}
        </li>
    );
}

/**
 * The saved checklist for whoever can see the requisition but not change it: the points that need attention first.
 */
function InspectionSummary({
    requisitionId,
    inspection,
    options,
    onClose,
}: {
    requisitionId: number;
    inspection: VehicleInspectionDetail;
    options: VehicleInspectionOptions;
    onClose: () => void;
}) {
    const labels = new Map(
        options.checkPoints.map((point) => [point.value, point.label]),
    );
    const resultLabels = new Map(
        options.results.map((result) => [result.value, result.label]),
    );
    const items = [...inspection.items].sort(
        (first, second) =>
            Number(second.result === 'needs_attention') -
            Number(first.result === 'needs_attention'),
    );

    return (
        <>
            <div className="scrollbar-subtle grid max-h-[calc(100dvh-13rem)] gap-4 overflow-y-auto px-6 py-5">
                <ol className="grid gap-2">
                    {items.map((item) => (
                        <li
                            key={item.id}
                            className={cn(
                                'grid gap-1.5 rounded-lg border p-3 text-sm',
                                item.result === 'needs_attention' &&
                                    'border-amber-500/60 bg-amber-500/5',
                            )}
                        >
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <span className="font-medium">
                                    {labels.get(item.check_point) ??
                                        item.check_point}
                                </span>
                                <span
                                    className={cn(
                                        'rounded-md border px-2 py-0.5 text-xs font-medium',
                                        resultTones[item.result],
                                    )}
                                >
                                    {resultLabels.get(item.result)}
                                </span>
                            </div>
                            {item.comment && (
                                <p className="whitespace-pre-line text-muted-foreground">
                                    {item.comment}
                                </p>
                            )}
                            {item.has_photo && (
                                <a
                                    href={photo.url({
                                        requisition: requisitionId,
                                        vehicleInspection: inspection.id,
                                        item: item.id,
                                    })}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="inline-flex w-fit items-center gap-1 text-xs font-medium text-brand-navy underline-offset-4 hover:underline dark:text-brand-orange"
                                >
                                    <ImageIcon className="size-3.5" />
                                    Ver foto
                                </a>
                            )}
                        </li>
                    ))}
                </ol>

                {inspection.notes && (
                    <div className="grid gap-1 text-sm">
                        <p className="text-muted-foreground">
                            Observaciones generales
                        </p>
                        <p className="whitespace-pre-line">
                            {inspection.notes}
                        </p>
                    </div>
                )}
            </div>

            <div className="flex justify-end border-t bg-muted/40 px-6 py-4">
                <Button type="button" variant="ghost" onClick={onClose}>
                    Cerrar
                </Button>
            </div>
        </>
    );
}
