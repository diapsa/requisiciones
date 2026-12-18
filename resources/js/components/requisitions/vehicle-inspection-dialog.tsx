import { Form } from '@inertiajs/react';
import { RequiredMark } from '@/components/ui/label';
import type { LucideIcon } from 'lucide-react';
import {
    BadgeCheck,
    BatteryMedium,
    BriefcaseMedical,
    Cable,
    Camera,
    CarFront,
    CheckCheck,
    CircleCheck,
    CircleDot,
    CircleMinus,
    Cog,
    Disc3,
    Droplet,
    Droplets,
    FireExtinguisher,
    Fuel,
    Gauge,
    Hammer,
    IdCard,
    LifeBuoy,
    Lightbulb,
    MessageSquarePlus,
    MoveVertical,
    RefreshCw,
    Route,
    ShieldCheck,
    Snowflake,
    Thermometer,
    TrafficCone,
    TriangleAlert,
    Wind,
    Wrench,
    X,
    Zap,
} from 'lucide-react';
import { Fragment, useId, useState } from 'react';
import type { MouseEvent, ReactNode } from 'react';
import { show as photo } from '@/actions/App/Http/Controllers/VehicleInspectionPhotoController';
import { update } from '@/actions/App/Http/Controllers/VehicleInspectionController';
import InputError from '@/components/input-error';
import {
    VehicleArticleChecks,
    VehicleArticlesSummary,
} from '@/components/requisitions/vehicle-articles';
import type { ArticleAnswers } from '@/components/requisitions/vehicle-articles';
import {
    countFiles,
    DamagePhotoFields,
    DamagePhotoList,
    maxFilesPerSave,
    PhotoThumbnail,
    tooManyFilesMessage,
    VehicleShotFields,
    VehicleShotsSummary,
} from '@/components/requisitions/vehicle-shots';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { useFileInput } from '@/hooks/use-file-input';
import { photoFiles } from '@/lib/files';
import { announceFormChange } from '@/lib/forms';
import { cn } from '@/lib/utils';
import type {
    FuelLevel,
    InspectionResult,
    RequisitionVehicleInspection,
    VehicleInspectionDetail,
    VehicleInspectionItem,
    VehicleInspectionOptions,
} from '@/types';

export const textareaClassName =
    'flex min-h-20 w-full min-w-0 rounded-lg border border-input bg-card px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/70 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 md:text-sm dark:aria-invalid:ring-destructive/40';

const kmFormatter = new Intl.NumberFormat('es-MX');

/**
 * "45,200 km", or a dash while the reading is missing.
 */
export function formatKm(km: number | null): string {
    return km === null ? '' : `${kmFormatter.format(km)} km`;
}

/**
 * How each result looks when it is chosen, so a point that needs attention stands out.
 */
export const resultTones: Record<InspectionResult, string> = {
    ok: 'border-emerald-600 bg-emerald-600/10 text-emerald-700 dark:border-emerald-400 dark:text-emerald-300',
    needs_attention:
        'border-amber-600 bg-amber-500/15 text-amber-800 dark:border-amber-400 dark:text-amber-300',
    not_applicable: 'border-foreground/40 bg-muted text-foreground',
};

const resultButtons: Record<
    InspectionResult,
    { label: string; icon: LucideIcon }
> = {
    ok: { label: 'Bien', icon: CircleCheck },
    needs_attention: { label: 'Atención', icon: TriangleAlert },
    not_applicable: { label: 'No aplica', icon: CircleMinus },
};

/**
 * The same buttons for documents and equipment, which are either in the vehicle or missing.
 */
const carriedResultButtons: typeof resultButtons = {
    ok: { label: 'Sí', icon: CircleCheck },
    needs_attention: { label: 'No', icon: TriangleAlert },
    not_applicable: { label: 'No aplica', icon: CircleMinus },
};

/**
 * The icon in front of each point, so the list can be skimmed on a phone.
 */
const pointIcons: Record<string, LucideIcon> = {
    registration_card: IdCard,
    insurance_policy: ShieldCheck,
    emissions_certificate: BadgeCheck,
    spare_tire: LifeBuoy,
    jack: Hammer,
    lug_wrench: Wrench,
    warning_triangles: TrafficCone,
    jumper_cables: Cable,
    fire_extinguisher: FireExtinguisher,
    first_aid_kit: BriefcaseMedical,
    brakes: Disc3,
    lights: Lightbulb,
    tires: CircleDot,
    suspension: MoveVertical,
    engine_oil: Droplet,
    coolant: Thermometer,
    transmission_fluid: Cog,
    fluid_leaks: Droplets,
    engine_belts: RefreshCw,
    hoses_clamps: Cable,
    spark_plugs_filters: Zap,
    battery: BatteryMedium,
    wipers: Wind,
    air_conditioning: Snowflake,
    planned_route: Route,
};

/**
 * How much of the tank each level fills, in percent, and its color: red on reserve, amber on a quarter and green from
 * half a tank up.
 */
const fuelTank: Record<FuelLevel, { percent: number; tone: string }> = {
    reserve: { percent: 8, tone: 'text-red-500' },
    quarter: { percent: 25, tone: 'text-amber-500' },
    half: { percent: 50, tone: 'text-emerald-500' },
    three_quarters: { percent: 75, tone: 'text-emerald-500' },
    full: { percent: 100, tone: 'text-emerald-500' },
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

type CheckPoint = VehicleInspectionOptions['checkPoints'][number];

/**
 * The points in the order the server sends them, split by group: Documentos, Equipo a bordo...
 */
function groupCheckPoints(
    checkPoints: CheckPoint[],
): { name: string; points: CheckPoint[] }[] {
    const groups: { name: string; points: CheckPoint[] }[] = [];

    for (const point of checkPoints) {
        const last = groups.at(-1);

        if (last?.name === point.group) {
            last.points.push(point);
        } else {
            groups.push({ name: point.group, points: [point] });
        }
    }

    return groups;
}

/**
 * The checklist of a vehicle before the trip, with the odometer and the fuel it leaves with. It is filled in
 * mostly on a phone: full screen there, a centered window on a computer. Whoever else can see the requisition opens
 * it read-only. A point that needs attention only warns.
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
    entry: RequisitionVehicleInspection & {
        inspection: VehicleInspectionDetail;
    };
    options: VehicleInspectionOptions;
    readOnly: boolean;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                keepOpenOnOutsideClick
                className="flex h-dvh max-h-dvh w-full max-w-full flex-col gap-0 overflow-hidden rounded-none border-0 p-0 sm:h-auto sm:max-h-[min(92dvh,60rem)] sm:max-w-2xl sm:rounded-xl sm:border [&>button:last-child]:top-5 [&>button:last-child]:right-5 [&>button:last-child]:text-white [&>button:last-child]:opacity-90 [&>button:last-child_svg]:size-5"
            >
                {readOnly ? (
                    <InspectionSummary
                        requisitionId={requisitionId}
                        entry={entry}
                        options={options}
                        onClose={() => onOpenChange(false)}
                    />
                ) : (
                    <InspectionForm
                        key={entry.inspection.inspected_at ?? 'pending'}
                        requisitionId={requisitionId}
                        entry={entry}
                        options={options}
                        onSaved={() => onOpenChange(false)}
                    />
                )}
            </DialogContent>
        </Dialog>
    );
}

/**
 * The navy band on top with the vehicle and its plates, and whatever the view adds under it (the progress).
 */
function InspectionHero({
    vehicle,
    subtitle,
    children,
}: {
    vehicle: RequisitionVehicleInspection['vehicle'];
    subtitle: string;
    children?: ReactNode;
}) {
    return (
        <div className="shrink-0 bg-brand-navy px-5 pt-[max(1.25rem,env(safe-area-inset-top))] pb-4 text-white sm:px-6">
            <div className="flex items-center gap-3 pr-10">
                <span className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white/10 text-brand-orange">
                    <CarFront className="size-6" />
                </span>
                <div className="grid min-w-0 gap-0.5">
                    <DialogDescription className="text-xs font-medium tracking-wide text-white/70 uppercase">
                        {subtitle}
                    </DialogDescription>
                    <DialogTitle className="flex flex-wrap items-center gap-x-2 gap-y-1 text-lg leading-tight font-semibold text-white">
                        <span className="wrap-anywhere">{vehicle.model}</span>
                        {vehicle.plate_number && (
                            <span className="rounded-md border border-white/30 bg-white px-1.5 py-0.5 font-mono text-xs font-bold tracking-wider text-brand-navy">
                                {vehicle.plate_number}
                            </span>
                        )}
                    </DialogTitle>
                </div>
            </div>
            {children}
        </div>
    );
}

function InspectionForm({
    requisitionId,
    entry,
    options,
    onSaved,
}: {
    requisitionId: number;
    entry: RequisitionVehicleInspection & {
        inspection: VehicleInspectionDetail;
    };
    options: VehicleInspectionOptions;
    onSaved: () => void;
}) {
    const inspection = entry.inspection;
    const savedItems = new Map(
        inspection.items.map((item) => [item.check_point, item]),
    );
    const [results, setResults] = useState<
        Partial<Record<string, InspectionResult>>
    >(() =>
        Object.fromEntries(
            inspection.items.map((item) => [item.check_point, item.result]),
        ),
    );
    const [departureKm, setDepartureKm] = useState<number | null>(
        inspection.departure_km,
    );
    const isBelowPreviousKm =
        departureKm !== null &&
        inspection.previous_km !== null &&
        departureKm < inspection.previous_km;
    const articles = inspection.articles;
    const [articleAnswers, setArticleAnswers] = useState<ArticleAnswers>(() =>
        Object.fromEntries(
            articles.map((article) => [
                article.id,
                article.departure_status ?? undefined,
            ]),
        ),
    );
    const askedPoints = options.checkPoints.filter((point) => point.is_asked);
    const checkedArticles = articles.filter(
        ({ id }) => articleAnswers[id] !== undefined,
    );
    const totalCount = askedPoints.length + articles.length;
    const checkedCount =
        askedPoints.filter((point) => results[point.value] !== undefined)
            .length + checkedArticles.length;
    const [missingShotCount, setMissingShotCount] = useState(0);
    const [tooManyFiles, setTooManyFiles] = useState<string | null>(null);
    const pendingCount = totalCount - checkedCount + missingShotCount;
    const attentionCount =
        askedPoints.filter(
            (point) => results[point.value] === 'needs_attention',
        ).length +
        checkedArticles.filter(
            ({ id }) =>
                articleAnswers[id] === 'poor' ||
                articleAnswers[id] === 'missing',
        ).length;

    const conditionPoints = askedPoints.filter((point) => !point.is_carried);
    const pendingConditionCount = conditionPoints.filter(
        (point) => results[point.value] === undefined,
    ).length;

    /**
     * The documents and the inventory are left out: each one has to be looked for in the vehicle.
     */
    function markPendingAsOk(event: MouseEvent<HTMLButtonElement>) {
        announceFormChange(event);
        setResults((current) => ({
            ...Object.fromEntries(
                conditionPoints.map((point) => [point.value, 'ok']),
            ),
            ...current,
        }));
    }

    return (
        <Form
            {...update.form({
                requisition: requisitionId,
                vehicleInspection: inspection.id,
            })}
            options={{ preserveScroll: true }}
            onBefore={(visit) => {
                const fileCount = countFiles(visit.data);

                setTooManyFiles(
                    fileCount > maxFilesPerSave
                        ? tooManyFilesMessage(fileCount)
                        : null,
                );

                return fileCount <= maxFilesPerSave;
            }}
            onSuccess={onSaved}
            className="flex min-h-0 flex-1 flex-col"
        >
            {({ processing, errors, progress }) => (
                <>
                    <InspectionHero
                        vehicle={entry.vehicle}
                        subtitle="Revisión antes del viaje"
                    >
                        <div className="mt-4 grid gap-1.5">
                            <div className="flex items-baseline justify-between text-xs text-white/80">
                                <span>
                                    <span className="text-sm font-semibold text-white tabular-nums">
                                        {checkedCount}/{totalCount}
                                    </span>{' '}
                                    puntos revisados
                                </span>
                                {attentionCount > 0 && (
                                    <span className="inline-flex items-center gap-1 font-medium text-brand-orange">
                                        <TriangleAlert className="size-3.5" />
                                        {attentionCount} con atención
                                    </span>
                                )}
                            </div>
                            <div
                                role="progressbar"
                                aria-label="Puntos revisados"
                                aria-valuemin={0}
                                aria-valuemax={totalCount}
                                aria-valuenow={checkedCount}
                                className="h-2 overflow-hidden rounded-full bg-white/15"
                            >
                                <div
                                    className="h-full rounded-full bg-brand-orange transition-[width] duration-300"
                                    style={{
                                        width: `${(checkedCount / totalCount) * 100}%`,
                                    }}
                                />
                            </div>
                        </div>
                    </InspectionHero>

                    <div className="relative scrollbar-subtle min-h-0 flex-1 overflow-y-auto bg-muted/30">
                        <div className="grid gap-6 px-4 py-5 sm:px-6">
                            {errors.requisition && (
                                <p className="flex gap-2 rounded-xl border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive-foreground">
                                    <TriangleAlert className="mt-0.5 size-4 shrink-0" />
                                    {errors.requisition}
                                </p>
                            )}

                            <section
                                aria-labelledby="departure-heading"
                                className="grid gap-4 rounded-2xl border bg-card p-4 shadow-xs"
                            >
                                <h3
                                    id="departure-heading"
                                    className="text-sm font-semibold"
                                >
                                    Al salir
                                </h3>
                                <OdometerInput
                                    id="departure-km"
                                    name="departure_km"
                                    label="Kilometraje"
                                    defaultValue={inspection.departure_km}
                                    disabled={processing}
                                    error={errors.departure_km}
                                    onValueChange={setDepartureKm}
                                />
                                {inspection.previous_km !== null && (
                                    <p
                                        aria-live="polite"
                                        className={cn(
                                            'flex gap-1.5 text-sm text-muted-foreground',
                                            isBelowPreviousKm &&
                                                'font-medium text-amber-700 dark:text-amber-300',
                                        )}
                                    >
                                        {isBelowPreviousKm && (
                                            <TriangleAlert className="mt-0.5 size-4 shrink-0" />
                                        )}
                                        <span>
                                            {isBelowPreviousKm
                                                ? `Es menor que el último registrado (${formatKm(inspection.previous_km)}). Revisa el odómetro.`
                                                : `Último registrado: ${formatKm(inspection.previous_km)}`}
                                        </span>
                                    </p>
                                )}
                                <FuelLevelPicker
                                    name="departure_fuel_level"
                                    label="Combustible"
                                    levels={options.fuelLevels}
                                    defaultValue={
                                        inspection.departure_fuel_level
                                    }
                                    disabled={processing}
                                    error={errors.departure_fuel_level}
                                />
                            </section>

                            <div className="grid gap-4 rounded-2xl border bg-card p-4 shadow-xs">
                                <VehicleShotFields
                                    requisitionId={requisitionId}
                                    inspection={inspection}
                                    moment="departure"
                                    options={options.shots}
                                    requiresShots={
                                        inspection.inspected_at === null
                                    }
                                    errors={errors}
                                    disabled={processing}
                                    onMissingCountChange={setMissingShotCount}
                                />
                                <DamagePhotoFields
                                    requisitionId={requisitionId}
                                    inspection={inspection}
                                    moment="departure"
                                    max={options.maxDamagePhotos}
                                    label="Daños que ya tiene, si los hay"
                                    errors={errors}
                                    disabled={processing}
                                />
                            </div>

                            {pendingConditionCount > 0 && (
                                <button
                                    type="button"
                                    onClick={markPendingAsOk}
                                    disabled={processing}
                                    className="flex items-center gap-3 rounded-2xl border border-dashed border-emerald-600/50 bg-emerald-600/5 px-4 py-3 text-left transition-colors hover:bg-emerald-600/10 focus-visible:ring-[3px] focus-visible:ring-ring/70 focus-visible:outline-none disabled:opacity-50"
                                >
                                    <span className="flex size-9 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                                        <CheckCheck className="size-5" />
                                    </span>
                                    <span className="grid gap-0.5 text-sm">
                                        <span className="font-semibold text-emerald-700 dark:text-emerald-300">
                                            Marcar como Bien lo pendiente (
                                            {pendingConditionCount})
                                        </span>
                                        <span className="text-xs text-muted-foreground">
                                            Luego cambia lo que no esté bien.
                                            Los documentos y el inventario se
                                            marcan uno por uno.
                                        </span>
                                    </span>
                                </button>
                            )}

                            {groupCheckPoints(askedPoints).map((group) => (
                                <Fragment key={group.name}>
                                    <section className="grid gap-2.5">
                                        <div className="flex items-end justify-between px-1">
                                            <div className="grid gap-0.5">
                                                <h3 className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                                                    {group.name}
                                                </h3>
                                                {group.points[0].is_carried && (
                                                    <p className="text-sm">
                                                        ¿El vehículo lo lleva?
                                                    </p>
                                                )}
                                            </div>
                                            <span className="text-xs text-muted-foreground tabular-nums">
                                                {
                                                    group.points.filter(
                                                        (point) =>
                                                            results[
                                                                point.value
                                                            ] !== undefined,
                                                    ).length
                                                }
                                                /{group.points.length}
                                            </span>
                                        </div>
                                        <ol className="grid gap-2.5">
                                            {group.points.map((point) => (
                                                <CheckPointField
                                                    key={point.value}
                                                    requisitionId={
                                                        requisitionId
                                                    }
                                                    inspectionId={inspection.id}
                                                    value={point.value}
                                                    label={point.label}
                                                    isCarried={point.is_carried}
                                                    results={
                                                        point.is_carried
                                                            ? options.carriedResults
                                                            : options.results
                                                    }
                                                    result={
                                                        results[point.value]
                                                    }
                                                    onResultChange={(result) =>
                                                        setResults(
                                                            (current) => ({
                                                                ...current,
                                                                [point.value]:
                                                                    result,
                                                            }),
                                                        )
                                                    }
                                                    saved={savedItems.get(
                                                        point.value,
                                                    )}
                                                    errors={errors}
                                                    disabled={processing}
                                                />
                                            ))}
                                        </ol>
                                    </section>

                                    {/* Next to the documents: both are looked for inside the vehicle. */}
                                    {group.points[0].is_carried &&
                                        articles.length > 0 && (
                                            <section className="grid gap-2.5">
                                                <div className="flex items-end justify-between px-1">
                                                    <div className="grid gap-0.5">
                                                        <h3 className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                                                            Inventario del
                                                            vehículo
                                                        </h3>
                                                        <p className="text-sm">
                                                            ¿El vehículo lo
                                                            lleva y en qué
                                                            estado?
                                                        </p>
                                                    </div>
                                                    <span className="text-xs text-muted-foreground tabular-nums">
                                                        {checkedArticles.length}
                                                        /{articles.length}
                                                    </span>
                                                </div>
                                                <VehicleArticleChecks
                                                    articles={articles}
                                                    moment="departure"
                                                    answers={articleAnswers}
                                                    onAnswer={(id, status) =>
                                                        setArticleAnswers(
                                                            (current) => ({
                                                                ...current,
                                                                [id]: status,
                                                            }),
                                                        )
                                                    }
                                                    errors={errors}
                                                    disabled={processing}
                                                />
                                            </section>
                                        )}
                                </Fragment>
                            ))}

                            <section className="grid gap-2">
                                <label
                                    htmlFor="inspection-notes"
                                    className="px-1 text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    Observaciones generales
                                </label>
                                <textarea
                                    id="inspection-notes"
                                    name="notes"
                                    maxLength={1000}
                                    defaultValue={inspection.notes ?? ''}
                                    placeholder="Algo más que deba saberse del vehículo"
                                    disabled={processing}
                                    aria-invalid={Boolean(errors.notes)}
                                    className={textareaClassName}
                                />
                                <InputError message={errors.notes} />
                            </section>
                        </div>
                    </div>

                    <div className="shrink-0 border-t bg-card px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] sm:px-6 sm:py-4">
                        {tooManyFiles && (
                            <p
                                role="alert"
                                className="mb-3 flex gap-2 text-sm text-destructive"
                            >
                                <TriangleAlert className="mt-0.5 size-4 shrink-0" />
                                {tooManyFiles}
                            </p>
                        )}
                        {progress && (
                            <div
                                role="progressbar"
                                aria-label="Subiendo las fotos"
                                aria-valuemin={0}
                                aria-valuemax={100}
                                aria-valuenow={progress.percentage ?? 0}
                                className="mb-3 h-1.5 overflow-hidden rounded-full bg-muted"
                            >
                                <div
                                    className="h-full bg-brand-orange transition-[width]"
                                    style={{
                                        width: `${progress.percentage ?? 0}%`,
                                    }}
                                />
                            </div>
                        )}
                        <div className="flex items-center gap-3">
                            <DialogClose asChild>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    disabled={processing}
                                    className="hidden sm:inline-flex"
                                >
                                    Cancelar
                                </Button>
                            </DialogClose>
                            <p className="hidden flex-1 text-xs text-muted-foreground sm:block">
                                Lo que requiere atención no impide el viaje: se
                                le avisa a quien autoriza.
                            </p>
                            <Button
                                type="submit"
                                size="lg"
                                disabled={processing}
                                className="h-12 flex-1 text-base sm:h-10 sm:flex-none sm:text-sm"
                            >
                                {processing ? <Spinner /> : <CheckCheck />}
                                {processing
                                    ? 'Guardando…'
                                    : pendingCount > 0
                                      ? `Guardar · faltan ${pendingCount}`
                                      : 'Guardar revisión'}
                            </Button>
                        </div>
                    </div>
                </>
            )}
        </Form>
    );
}

/**
 * A big odometer field with the numeric keypad on phones.
 */
export function OdometerInput({
    id,
    name,
    label,
    defaultValue,
    disabled,
    error,
    onValueChange,
    required = true,
    autoFocus,
}: {
    id: string;
    name: string;
    label: string;
    defaultValue: number | null;
    disabled: boolean;
    error?: string;
    onValueChange?: (km: number | null) => void;
    required?: boolean;
    autoFocus?: boolean;
}) {
    return (
        <div className="grid gap-1.5">
            <label
                htmlFor={id}
                className="flex items-center gap-1.5 text-xs font-medium text-muted-foreground"
            >
                <Gauge className="size-4" />
                <span>
                    {label}
                    {required && <RequiredMark />}
                </span>
            </label>
            <div
                className={cn(
                    'flex items-center rounded-xl border bg-muted/40 px-4 transition-[color,box-shadow] focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/70',
                    error && 'border-destructive',
                )}
            >
                <input
                    id={id}
                    name={name}
                    type="number"
                    inputMode="numeric"
                    min={0}
                    step={1}
                    required={required}
                    autoFocus={autoFocus}
                    defaultValue={defaultValue ?? ''}
                    placeholder="0"
                    disabled={disabled}
                    aria-invalid={Boolean(error)}
                    onChange={(event) =>
                        onValueChange?.(
                            event.target.value === ''
                                ? null
                                : Number(event.target.value),
                        )
                    }
                    className="h-14 w-full min-w-0 [appearance:textfield] bg-transparent font-mono text-3xl font-semibold tracking-wider tabular-nums outline-none placeholder:text-muted-foreground/40 disabled:opacity-50 [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                />
                <span className="text-sm font-semibold text-muted-foreground">
                    km
                </span>
            </div>
            <InputError message={error} />
        </div>
    );
}

/**
 * The tank as a donut that fills clockwise, with a fuel pump in the middle. The level is always written next to it.
 */
function FuelDonut({
    level,
    className,
}: {
    level: FuelLevel | null;
    className?: string;
}) {
    const tank = level ? fuelTank[level] : null;

    return (
        <span
            aria-hidden="true"
            className={cn(
                'relative inline-flex shrink-0 items-center justify-center text-muted-foreground transition-colors duration-300',
                tank?.tone,
                className,
            )}
        >
            <svg viewBox="0 0 40 40" className="size-full -rotate-90">
                <circle
                    cx="20"
                    cy="20"
                    r="17"
                    fill="none"
                    strokeWidth="5"
                    className="stroke-foreground/10"
                />
                <circle
                    cx="20"
                    cy="20"
                    r="17"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="5"
                    pathLength={100}
                    strokeDasharray="100 100"
                    strokeDashoffset={100 - (tank?.percent ?? 0)}
                    className="transition-[stroke-dashoffset] duration-500 motion-reduce:transition-none"
                />
            </svg>
            <Fuel className="absolute size-[42%]" />
        </span>
    );
}

/**
 * The tank fills as the level is tapped.
 */
export function FuelLevelPicker({
    name,
    label,
    levels,
    defaultValue,
    disabled,
    error,
}: {
    name: string;
    label: string;
    levels: VehicleInspectionOptions['fuelLevels'];
    defaultValue: FuelLevel | null;
    disabled: boolean;
    error?: string;
}) {
    const [value, setValue] = useState<FuelLevel | null>(defaultValue);
    const selected = levels.find((level) => level.value === value);

    return (
        <fieldset className="grid gap-1.5">
            <legend className="mb-1.5 flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                <Fuel className="size-4" />
                <span>
                    {label}
                    <RequiredMark />
                </span>
            </legend>
            <div
                className={cn(
                    'grid gap-3 rounded-xl border bg-muted/40 p-3',
                    error && 'border-destructive',
                )}
            >
                <div className="flex items-center justify-center gap-4">
                    <FuelDonut level={value} className="size-20" />
                    <span
                        className={cn(
                            'min-w-24 text-2xl font-semibold tabular-nums',
                            !selected &&
                                'text-sm font-normal text-muted-foreground',
                        )}
                    >
                        {selected?.label ?? 'Toca el nivel'}
                    </span>
                </div>
                <div className="grid grid-cols-[1.4fr_repeat(4,1fr)] gap-1.5">
                    {levels.map((level) => (
                        <label
                            key={level.value}
                            className={cn(
                                'relative flex h-11 cursor-pointer items-center justify-center rounded-lg border bg-card text-xs font-medium text-muted-foreground tabular-nums transition-colors select-none focus-within:ring-[3px] focus-within:ring-ring/70 hover:bg-muted/60',
                                value === level.value &&
                                    'border-2 border-foreground font-bold text-foreground',
                                disabled && 'pointer-events-none opacity-50',
                            )}
                        >
                            <input
                                type="radio"
                                name={name}
                                value={level.value}
                                checked={value === level.value}
                                onChange={() => setValue(level.value)}
                                required
                                disabled={disabled}
                                className="sr-only"
                            />
                            {level.label}
                        </label>
                    ))}
                </div>
            </div>
            <InputError message={error} />
        </fieldset>
    );
}

/**
 * The fuel it left or came back with, for the card and the read-only view.
 */
function FuelReading({
    level,
    levels,
}: {
    level: FuelLevel | null;
    levels: VehicleInspectionOptions['fuelLevels'];
}) {
    const selected = levels.find((option) => option.value === level);

    if (!selected) {
        return null;
    }

    return (
        <span className="flex flex-wrap items-center gap-x-2.5 gap-y-1">
            <FuelDonut level={selected.value} className="size-10" />
            <span className="text-base">{selected.label}</span>
        </span>
    );
}

/**
 * One point: three big buttons for the result and, when it needs attention or the person wants to, a comment and a
 * photo taken with the phone.
 */
function CheckPointField({
    requisitionId,
    inspectionId,
    value,
    label,
    isCarried,
    results,
    result,
    onResultChange,
    saved,
    errors,
    disabled,
}: {
    requisitionId: number;
    inspectionId: number;
    value: string;
    label: string;
    isCarried: boolean;
    results: VehicleInspectionOptions['results'];
    result: InspectionResult | undefined;
    onResultChange: (result: InspectionResult) => void;
    saved: VehicleInspectionItem | undefined;
    errors: Record<string, string>;
    disabled: boolean;
}) {
    const [wantsDetails, setWantsDetails] = useState(false);
    const needsAttention = result === 'needs_attention';
    const needsComment = needsAttention && !isCarried;
    const buttons = isCarried ? carriedResultButtons : resultButtons;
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
    const PointIcon = pointIcons[value] ?? CarFront;

    return (
        <li
            className={cn(
                'grid gap-3 rounded-2xl border bg-card p-3.5 shadow-xs transition-colors',
                result === 'ok' && 'border-emerald-600/40',
                needsAttention && 'border-amber-500/70 bg-amber-500/5',
                resultError && 'border-destructive',
            )}
        >
            <fieldset className="grid gap-3">
                <legend className="sr-only">{label}</legend>
                <div className="flex items-center gap-3" aria-hidden="true">
                    <span
                        className={cn(
                            'flex size-10 shrink-0 items-center justify-center rounded-xl bg-muted text-muted-foreground transition-colors',
                            result === 'ok' &&
                                'bg-emerald-600/15 text-emerald-700 dark:text-emerald-300',
                            needsAttention &&
                                'bg-amber-500/20 text-amber-700 dark:text-amber-300',
                        )}
                    >
                        <PointIcon className="size-5" />
                    </span>
                    <p className="text-sm leading-snug font-medium">{label}</p>
                </div>
                <div className="grid grid-cols-3 gap-2">
                    {results.map((option) => {
                        const ResultIcon = buttons[option.value].icon;
                        const isChosen = result === option.value;

                        return (
                            <label
                                key={option.value}
                                title={option.label}
                                className={cn(
                                    'relative flex h-12 cursor-pointer items-center justify-center gap-1.5 rounded-xl border bg-card px-1 text-sm font-medium text-muted-foreground transition-colors select-none focus-within:ring-[3px] focus-within:ring-ring/70 hover:bg-muted/60 active:scale-[0.98]',
                                    isChosen &&
                                        cn(
                                            'border-2 font-semibold',
                                            resultTones[option.value],
                                        ),
                                    disabled &&
                                        'pointer-events-none opacity-50',
                                )}
                            >
                                <input
                                    type="radio"
                                    name={`${field}[result]`}
                                    value={option.value}
                                    checked={isChosen}
                                    onChange={() =>
                                        onResultChange(option.value)
                                    }
                                    required
                                    disabled={disabled}
                                    aria-label={option.label}
                                    className="sr-only"
                                />
                                <ResultIcon className="size-4 shrink-0" />
                                <span className="truncate">
                                    {buttons[option.value].label}
                                </span>
                            </label>
                        );
                    })}
                </div>
            </fieldset>
            <InputError message={resultError} />

            {showDetails ? (
                <div className="grid gap-2.5">
                    <div className="grid gap-1.5">
                        <label
                            htmlFor={`inspection-${value}-comment`}
                            className="text-xs font-medium"
                        >
                            {needsComment ? (
                                <>
                                    ¿Qué requiere atención?
                                    <RequiredMark />
                                </>
                            ) : (
                                'Comentario'
                            )}
                        </label>
                        <textarea
                            id={`inspection-${value}-comment`}
                            name={`${field}[comment]`}
                            maxLength={500}
                            defaultValue={saved?.comment ?? ''}
                            required={needsComment}
                            disabled={disabled}
                            placeholder={
                                needsComment
                                    ? 'Ej. la llanta trasera izquierda está baja'
                                    : undefined
                            }
                            aria-invalid={Boolean(commentError)}
                            className={textareaClassName}
                        />
                        <InputError message={commentError} />
                    </div>

                    <PhotoField
                        name={`${field}[photo]`}
                        removeName={`${field}[remove_photo]`}
                        label={label}
                        savedPhotoUrl={
                            saved?.has_photo
                                ? photo.url({
                                      requisition: requisitionId,
                                      vehicleInspection: inspectionId,
                                      item: saved.id,
                                  })
                                : null
                        }
                        error={photoError}
                        disabled={disabled}
                    />
                </div>
            ) : (
                <button
                    type="button"
                    onClick={() => setWantsDetails(true)}
                    disabled={disabled}
                    className="inline-flex w-fit items-center gap-1.5 rounded-md py-1 text-xs font-medium text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                >
                    <MessageSquarePlus className="size-4" />
                    Agregar comentario o foto
                </button>
            )}
        </li>
    );
}

/**
 * The camera button, where a photo can also be dropped, with a thumbnail of it: the one just taken or the one already
 * saved.
 */
export function PhotoField({
    name,
    removeName,
    label,
    savedPhotoUrl,
    error,
    disabled,
}: {
    name: string;
    removeName: string;
    label: string;
    savedPhotoUrl: string | null;
    error?: string;
    disabled: boolean;
}) {
    const [removesPhoto, setRemovesPhoto] = useState(false);
    const {
        selected,
        problem,
        isDraggingOver,
        clear,
        inputProps,
        dropAreaProps,
    } = useFileInput(photoFiles, {
        disabled,
        shrink: true,
        onFile: () => setRemovesPhoto(false),
    });
    const inputId = useId();
    const message = problem ?? error;
    const thumbnailUrl = selected?.url ?? (removesPhoto ? null : savedPhotoUrl);

    return (
        <div className="grid gap-1.5">
            <div {...dropAreaProps} className="flex items-center gap-3">
                {thumbnailUrl && (
                    <PhotoThumbnail url={thumbnailUrl} label={label} />
                )}
                <label
                    htmlFor={inputId}
                    className={cn(
                        'relative flex min-h-12 flex-1 cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-input px-3 py-2 text-sm font-medium transition-colors focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/70 hover:bg-muted/50',
                        message && 'border-destructive',
                        isDraggingOver &&
                            'border-solid border-brand-orange bg-brand-orange/10',
                        disabled && 'pointer-events-none opacity-50',
                    )}
                >
                    <Camera className="size-5 shrink-0 text-muted-foreground" />
                    {isDraggingOver ? (
                        'Suéltala aquí'
                    ) : (
                        <>
                            <span className="pointer-coarse:hidden">
                                {thumbnailUrl
                                    ? 'Arrastra otra foto o haz clic para cambiarla'
                                    : 'Arrastra la foto aquí o haz clic para elegirla'}
                            </span>
                            <span className="hidden pointer-coarse:inline">
                                {thumbnailUrl
                                    ? 'Cambiar foto'
                                    : 'Tomar o elegir foto'}
                            </span>
                        </>
                    )}
                    <input
                        {...inputProps}
                        id={inputId}
                        name={name}
                        aria-label={`Foto de ${label}`}
                        aria-invalid={Boolean(message)}
                        className="sr-only"
                    />
                </label>
                {selected && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        className="size-12 shrink-0 rounded-xl text-muted-foreground"
                        onClick={clear}
                        disabled={disabled}
                        aria-label="Quitar la foto elegida"
                    >
                        <X className="size-5" />
                    </Button>
                )}
                {savedPhotoUrl && !selected && !removesPhoto && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        className="size-12 shrink-0 rounded-xl text-muted-foreground"
                        onClick={() => setRemovesPhoto(true)}
                        disabled={disabled}
                        aria-label="Quitar la foto"
                    >
                        <X className="size-5" />
                    </Button>
                )}
            </div>
            {removesPhoto && (
                <p className="flex items-center justify-between gap-2 text-xs text-muted-foreground">
                    La foto se quitará al guardar.
                    <button
                        type="button"
                        onClick={() => setRemovesPhoto(false)}
                        className="font-medium text-foreground underline-offset-4 hover:underline"
                    >
                        Deshacer
                    </button>
                </p>
            )}
            {removesPhoto && (
                <input type="hidden" name={removeName} value="1" />
            )}
            <InputError role="alert" message={message ?? undefined} />
        </div>
    );
}

/**
 * The saved checklist for whoever can see the requisition but not change it: the trip readings, the points that need
 * attention first and then the rest by group.
 */
function InspectionSummary({
    requisitionId,
    entry,
    options,
    onClose,
}: {
    requisitionId: number;
    entry: RequisitionVehicleInspection & {
        inspection: VehicleInspectionDetail;
    };
    options: VehicleInspectionOptions;
    onClose: () => void;
}) {
    const inspection = entry.inspection;
    const items = new Map(
        inspection.items.map((item) => [item.check_point, item]),
    );
    const points = options.checkPoints.filter(
        (point) => point.is_asked || items.has(point.value),
    );
    const attentionPoints = points.filter(
        (point) => items.get(point.value)?.result === 'needs_attention',
    );
    const otherPoints = points.filter(
        (point) => items.get(point.value)?.result !== 'needs_attention',
    );
    const articles = inspection.articles.filter(
        (article) => article.departure_status !== null,
    );
    const okCount =
        inspection.items.filter((item) => item.result === 'ok').length +
        articles.filter((article) => article.problem === null).length;

    return (
        <>
            <InspectionHero
                vehicle={entry.vehicle}
                subtitle={`Revisó ${inspection.inspector ?? 'el responsable'}`}
            >
                <div className="mt-4 flex flex-wrap gap-2 text-xs font-medium">
                    <span className="inline-flex items-center gap-1 rounded-full bg-emerald-500/20 px-2.5 py-1 text-emerald-200">
                        <CircleCheck className="size-3.5" />
                        {okCount} bien
                    </span>
                    {inspection.attention_count > 0 && (
                        <span className="inline-flex items-center gap-1 rounded-full bg-brand-orange/25 px-2.5 py-1 text-brand-orange">
                            <TriangleAlert className="size-3.5" />
                            {inspection.attention_count} con atención
                        </span>
                    )}
                </div>
            </InspectionHero>

            <div className="relative scrollbar-subtle min-h-0 flex-1 overflow-y-auto bg-muted/30">
                <div className="grid gap-6 px-4 py-5 sm:px-6">
                    <TripReadings
                        requisitionId={requisitionId}
                        inspection={inspection}
                        options={options}
                    />

                    <VehicleShotsSummary
                        requisitionId={requisitionId}
                        inspection={inspection}
                        options={options.shots}
                    />

                    {attentionPoints.length > 0 && (
                        <SummaryGroup
                            title="Requieren atención"
                            points={attentionPoints}
                            items={items}
                            options={options}
                            requisitionId={requisitionId}
                            inspectionId={inspection.id}
                        />
                    )}

                    {articles.length > 0 && (
                        <VehicleArticlesSummary articles={articles} />
                    )}

                    {groupCheckPoints(otherPoints).map((group) => (
                        <SummaryGroup
                            key={group.name}
                            title={group.name}
                            points={group.points}
                            items={items}
                            options={options}
                            requisitionId={requisitionId}
                            inspectionId={inspection.id}
                        />
                    ))}

                    {inspection.notes && (
                        <section className="grid gap-2">
                            <h3 className="px-1 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                                Observaciones generales
                            </h3>
                            <p className="rounded-2xl border bg-card p-4 text-sm whitespace-pre-line">
                                {inspection.notes}
                            </p>
                        </section>
                    )}
                </div>
            </div>

            <div className="flex shrink-0 justify-end border-t bg-card px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] sm:px-6 sm:py-4">
                <Button
                    type="button"
                    variant="outline"
                    onClick={onClose}
                    className="h-12 flex-1 sm:h-9 sm:flex-none"
                >
                    Cerrar
                </Button>
            </div>
        </>
    );
}

/**
 * The four odometer readings in trip order, the fuel, what was driven on each part of the trip and, once it is back,
 * whether it has any damage.
 */
export function TripReadings({
    requisitionId,
    inspection,
    options,
}: {
    requisitionId: number;
    inspection: VehicleInspectionDetail;
    options: VehicleInspectionOptions;
}) {
    const readings = [
        { label: 'Km de salida', km: inspection.departure_km },
        {
            label: 'Km al llegar al destino',
            km: inspection.destination_arrival_km,
        },
        {
            label: 'Km al salir del destino',
            km: inspection.destination_departure_km,
        },
        { label: 'Km de regreso', km: inspection.arrival_km },
    ];
    const distances = [
        { label: 'Ida', km: inspection.outbound_km },
        { label: 'En el destino', km: inspection.local_km },
        { label: 'Regreso', km: inspection.return_km },
        { label: 'Recorrido total', km: inspection.distance_km },
    ].filter((distance) => distance.km !== null);
    const fuel: { label: string; value: ReactNode }[] = [
        {
            label: 'Combustible al salir',
            value: (
                <FuelReading
                    level={inspection.departure_fuel_level}
                    levels={options.fuelLevels}
                />
            ),
        },
        {
            label: 'Combustible al regresar',
            value: (
                <FuelReading
                    level={inspection.arrival_fuel_level}
                    levels={options.fuelLevels}
                />
            ),
        },
    ];

    return (
        <div className="@container grid gap-2">
            <dl className="grid grid-cols-2 gap-2 @xl:grid-cols-4">
                {readings.map((reading) => (
                    <div
                        key={reading.label}
                        className="grid content-between gap-1 rounded-xl border bg-card px-3 py-2.5"
                    >
                        <dt className="text-xs text-muted-foreground">
                            {reading.label}
                        </dt>
                        <dd className="text-sm font-semibold tabular-nums">
                            {formatKm(reading.km)}
                        </dd>
                    </div>
                ))}
                {fuel.map((tile) => (
                    <div
                        key={tile.label}
                        className="grid content-start gap-1 rounded-xl border bg-card px-3 py-2.5 @xl:col-span-2"
                    >
                        <dt className="text-xs text-muted-foreground">
                            {tile.label}
                        </dt>
                        <dd className="text-sm font-semibold tabular-nums">
                            {tile.value}
                        </dd>
                    </div>
                ))}
            </dl>
            {distances.length > 0 && (
                <dl className="grid grid-cols-2 gap-x-2 gap-y-3 rounded-xl border border-brand-orange/50 bg-brand-orange/10 px-3 py-2.5 @xl:grid-cols-4">
                    {distances.map((distance) => (
                        <div key={distance.label} className="grid gap-0.5">
                            <dt className="text-xs text-muted-foreground">
                                {distance.label}
                            </dt>
                            <dd className="text-sm font-semibold tabular-nums">
                                {formatKm(distance.km)}
                            </dd>
                        </div>
                    ))}
                </dl>
            )}
            <ArrivalDamage
                requisitionId={requisitionId}
                inspection={inspection}
            />
        </div>
    );
}

/**
 * The damage the vehicle came back with and its photos. An arrival recorded before the fuel and the damage were asked
 * says nothing about it.
 */
function ArrivalDamage({
    requisitionId,
    inspection,
}: {
    requisitionId: number;
    inspection: VehicleInspectionDetail;
}) {
    const photos = inspection.shots.filter(
        (shot) => shot.moment === 'arrival' && shot.shot === 'damage',
    );

    if (inspection.arrival_damage === null) {
        return inspection.arrival_fuel_level === null ? null : (
            <p className="flex items-center gap-2 px-1 text-sm text-emerald-700 dark:text-emerald-400">
                <CircleCheck className="size-4 shrink-0" />
                Regresó sin daños
            </p>
        );
    }

    return (
        <div className="flex items-start gap-3 rounded-xl border border-amber-500/60 bg-amber-500/10 px-3 py-2.5">
            <TriangleAlert className="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400" />
            <div className="grid min-w-0 flex-1 gap-2 text-sm">
                <div className="grid gap-0.5">
                    <p className="font-medium">Regresó con un daño</p>
                    <p className="wrap-anywhere whitespace-pre-line text-muted-foreground">
                        {inspection.arrival_damage}
                    </p>
                </div>
                {photos.length > 0 && (
                    <DamagePhotoList
                        requisitionId={requisitionId}
                        inspectionId={inspection.id}
                        photos={photos}
                    />
                )}
            </div>
        </div>
    );
}

function SummaryGroup({
    title,
    points,
    items,
    options,
    requisitionId,
    inspectionId,
}: {
    title: string;
    points: CheckPoint[];
    items: Map<string, VehicleInspectionItem>;
    options: VehicleInspectionOptions;
    requisitionId: number;
    inspectionId: number;
}) {
    const resultLabels = new Map(
        options.results.map((result) => [result.value, result.label]),
    );
    const carriedResultLabels = new Map(
        options.carriedResults.map((result) => [result.value, result.label]),
    );

    return (
        <section className="grid gap-2">
            <h3 className="px-1 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                {title}
            </h3>
            <ol className="divide-y overflow-hidden rounded-2xl border bg-card">
                {points.map((point) => {
                    const item = items.get(point.value);
                    const PointIcon = pointIcons[point.value] ?? CarFront;

                    return (
                        <li
                            key={point.value}
                            className={cn(
                                'grid gap-2 p-3',
                                item?.result === 'needs_attention' &&
                                    'bg-amber-500/5',
                            )}
                        >
                            <div className="flex items-center gap-3">
                                <PointIcon className="size-5 shrink-0 text-muted-foreground" />
                                <span className="min-w-0 flex-1 text-sm font-medium">
                                    {point.label}
                                </span>
                                {item && (
                                    <span
                                        className={cn(
                                            'shrink-0 rounded-full border px-2 py-0.5 text-xs font-medium',
                                            resultTones[item.result],
                                        )}
                                    >
                                        {(point.is_carried
                                            ? carriedResultLabels
                                            : resultLabels
                                        ).get(item.result)}
                                    </span>
                                )}
                            </div>
                            {item && (item.comment || item.has_photo) && (
                                <div className="flex items-start gap-3 pl-8">
                                    {item.comment && (
                                        <p className="min-w-0 flex-1 text-sm whitespace-pre-line text-muted-foreground">
                                            {item.comment}
                                        </p>
                                    )}
                                    {item.has_photo && (
                                        <PhotoThumbnail
                                            url={photo.url({
                                                requisition: requisitionId,
                                                vehicleInspection: inspectionId,
                                                item: item.id,
                                            })}
                                            label={point.label}
                                        />
                                    )}
                                </div>
                            )}
                        </li>
                    );
                })}
            </ol>
        </section>
    );
}
