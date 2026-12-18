import { Form } from '@inertiajs/react';
import { RequiredMark } from '@/components/ui/label';
import {
    CheckCheck,
    CircleCheck,
    Flag,
    Route,
    TriangleAlert,
} from 'lucide-react';
import { useState } from 'react';
import { update as recordArrival } from '@/actions/App/Http/Controllers/VehicleInspectionArrivalController';
import InputError from '@/components/input-error';
import { VehicleArticleChecks } from '@/components/requisitions/vehicle-articles';
import type { ArticleAnswers } from '@/components/requisitions/vehicle-articles';
import {
    countFiles,
    DamagePhotoFields,
    maxFilesPerSave,
    tooManyFilesMessage,
    VehicleShotFields,
} from '@/components/requisitions/vehicle-shots';
import {
    formatKm,
    FuelLevelPicker,
    OdometerInput,
    textareaClassName,
    vehicleName,
} from '@/components/requisitions/vehicle-inspection-dialog';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';
import type {
    RequisitionVehicleInspection,
    VehicleInspectionDetail,
    VehicleInspectionOptions,
} from '@/types';

/**
 * How the vehicle comes back: the odometer, with the distance driven as it is typed, the fuel, any damage and what it
 * carries.
 */
export function VehicleArrivalDialog({
    open,
    onOpenChange,
    requisitionId,
    vehicle,
    inspection,
    options,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    requisitionId: number;
    vehicle: RequisitionVehicleInspection['vehicle'];
    inspection: VehicleInspectionDetail;
    options: VehicleInspectionOptions;
}) {
    /* The kilometers come back with every arrival; the fuel was asked later, so an old arrival has none. */
    const isFirstArrival = inspection.arrival_km === null;
    const [missingShotCount, setMissingShotCount] = useState(0);
    const [tooManyFiles, setTooManyFiles] = useState<string | null>(null);
    const [arrivalKm, setArrivalKm] = useState<number | null>(
        inspection.arrival_km,
    );
    /** What left with the vehicle has to come back with it. */
    const articles = inspection.articles.filter(
        ({ departure_status }) =>
            departure_status !== null && departure_status !== 'missing',
    );
    const [answers, setAnswers] = useState<ArticleAnswers>(() =>
        Object.fromEntries(
            articles.map((article) => [
                article.id,
                article.arrival_status ?? undefined,
            ]),
        ),
    );
    const isMissingDestination =
        inspection.destination_arrival_km === null ||
        inspection.destination_departure_km === null;
    const distanceKm =
        arrivalKm !== null &&
        inspection.departure_km !== null &&
        arrivalKm >= inspection.departure_km
            ? arrivalKm - inspection.departure_km
            : null;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                keepOpenOnOutsideClick
                className="gap-0 overflow-hidden p-0 sm:max-w-2xl"
            >
                <DialogHeader className="flex-row items-center gap-4 border-b px-6 py-5 text-left">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-orange/15 text-brand-navy dark:text-brand-orange">
                        <Flag className="size-5" />
                    </span>
                    <div className="grid gap-1">
                        <DialogTitle>Registrar regreso</DialogTitle>
                        <DialogDescription>
                            {vehicleName(vehicle)}
                        </DialogDescription>
                    </div>
                </DialogHeader>

                <Form
                    {...recordArrival.form({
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
                    onSuccess={() => onOpenChange(false)}
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="relative scrollbar-subtle grid max-h-[calc(100dvh-17rem)] gap-5 overflow-y-auto px-6 py-5 sm:max-h-[calc(100dvh-13rem)]">
                                <p className="text-sm text-muted-foreground">
                                    Salió con{' '}
                                    <span className="font-semibold text-foreground tabular-nums">
                                        {formatKm(inspection.departure_km)}
                                    </span>
                                    . Escribe lo que marca el odómetro al
                                    regresar.
                                </p>
                                <OdometerInput
                                    id="arrival-km"
                                    name="arrival_km"
                                    label="Kilometraje de regreso"
                                    defaultValue={inspection.arrival_km}
                                    disabled={processing}
                                    error={errors.arrival_km}
                                    onValueChange={setArrivalKm}
                                    autoFocus
                                />
                                <div className="flex items-center justify-between rounded-xl border border-brand-orange/50 bg-brand-orange/10 px-4 py-3">
                                    <span className="flex items-center gap-2 text-sm font-medium">
                                        <Route className="size-4" />
                                        Recorrido total
                                    </span>
                                    <span className="text-lg font-semibold tabular-nums">
                                        {formatKm(distanceKm)}
                                    </span>
                                </div>
                                {isMissingDestination && (
                                    <p className="text-sm text-muted-foreground">
                                        Falta el kilometraje del destino. Puedes
                                        guardar el regreso y registrarlo
                                        después.
                                    </p>
                                )}
                                <FuelLevelPicker
                                    name="arrival_fuel_level"
                                    label="Combustible al regresar"
                                    levels={options.fuelLevels}
                                    defaultValue={inspection.arrival_fuel_level}
                                    disabled={processing}
                                    error={errors.arrival_fuel_level}
                                />
                                <VehicleShotFields
                                    requisitionId={requisitionId}
                                    inspection={inspection}
                                    moment="arrival"
                                    options={options.shots}
                                    requiresShots={isFirstArrival}
                                    errors={errors}
                                    disabled={processing}
                                    onMissingCountChange={setMissingShotCount}
                                />
                                <DamageFields
                                    requisitionId={requisitionId}
                                    inspection={inspection}
                                    maxDamagePhotos={options.maxDamagePhotos}
                                    errors={errors}
                                    disabled={processing}
                                />
                                {articles.length > 0 && (
                                    <section className="grid gap-3">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <h3 className="text-sm font-medium">
                                                ¿Regresó con lo que llevaba?
                                            </h3>
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                onClick={() =>
                                                    setAnswers(
                                                        Object.fromEntries(
                                                            articles.map(
                                                                (article) => [
                                                                    article.id,
                                                                    article.known_status,
                                                                ],
                                                            ),
                                                        ),
                                                    )
                                                }
                                                disabled={processing}
                                            >
                                                <CheckCheck />
                                                Todo regresó como salió
                                            </Button>
                                        </div>
                                        <VehicleArticleChecks
                                            articles={articles}
                                            moment="arrival"
                                            answers={answers}
                                            onAnswer={(id, status) =>
                                                setAnswers((current) => ({
                                                    ...current,
                                                    [id]: status,
                                                }))
                                            }
                                            errors={errors}
                                            disabled={processing}
                                        />
                                    </section>
                                )}
                                <InputError message={errors.requisition} />
                            </div>

                            {tooManyFiles && (
                                <p
                                    role="alert"
                                    className="flex gap-2 border-t px-6 pt-3 text-sm text-destructive"
                                >
                                    <TriangleAlert className="mt-0.5 size-4 shrink-0" />
                                    {tooManyFiles}
                                </p>
                            )}
                            <div className="flex flex-col-reverse gap-3 border-t bg-muted/40 px-6 py-4 sm:flex-row sm:justify-end">
                                <DialogClose asChild>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        disabled={processing}
                                    >
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {processing ? <Spinner /> : <Flag />}
                                    {missingShotCount > 0
                                        ? `Guardar regreso · faltan ${missingShotCount} fotos`
                                        : 'Guardar regreso'}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

const damageAnswers = [
    {
        value: '0',
        label: 'No',
        icon: CircleCheck,
        tone: 'border-emerald-600 bg-emerald-600/10 text-emerald-700 dark:border-emerald-400 dark:text-emerald-300',
    },
    {
        value: '1',
        label: 'Sí',
        icon: TriangleAlert,
        tone: 'border-amber-600 bg-amber-500/15 text-amber-800 dark:border-amber-400 dark:text-amber-300',
    },
];

/**
 * Whether it came back with any damage and, only then, what happened and its photos. Nothing is chosen the first time,
 * so nobody says "No" without looking.
 */
function DamageFields({
    requisitionId,
    inspection,
    maxDamagePhotos,
    errors,
    disabled,
}: {
    requisitionId: number;
    inspection: VehicleInspectionDetail;
    maxDamagePhotos: number;
    errors: Record<string, string>;
    disabled: boolean;
}) {
    const [answer, setAnswer] = useState<string | null>(() => {
        if (inspection.arrival_damage !== null) {
            return '1';
        }

        return inspection.arrival_fuel_level === null ? null : '0';
    });

    return (
        <div className="grid gap-3">
            <fieldset className="grid gap-1.5">
                <legend className="mb-1.5 text-sm font-medium">
                    ¿Regresó con algún daño?
                    <RequiredMark />
                </legend>
                <div className="grid grid-cols-2 gap-2">
                    {damageAnswers.map((option) => (
                        <label
                            key={option.value}
                            className={cn(
                                'relative flex h-12 cursor-pointer items-center justify-center gap-1.5 rounded-xl border bg-card text-sm font-medium text-muted-foreground transition-colors select-none focus-within:ring-[3px] focus-within:ring-ring/70 hover:bg-muted/60',
                                answer === option.value &&
                                    cn('border-2 font-semibold', option.tone),
                                disabled && 'pointer-events-none opacity-50',
                            )}
                        >
                            <input
                                type="radio"
                                name="has_damage"
                                value={option.value}
                                checked={answer === option.value}
                                onChange={() => setAnswer(option.value)}
                                required
                                disabled={disabled}
                                className="sr-only"
                            />
                            <option.icon className="size-4 shrink-0" />
                            {option.label}
                        </label>
                    ))}
                </div>
                <InputError message={errors.has_damage} />
            </fieldset>

            {answer === '1' && (
                <>
                    <div className="grid gap-1.5">
                        <label
                            htmlFor="arrival-damage"
                            className="text-xs font-medium"
                        >
                            ¿Qué daño tiene?
                            <RequiredMark />
                        </label>
                        <textarea
                            id="arrival-damage"
                            name="arrival_damage"
                            maxLength={500}
                            defaultValue={inspection.arrival_damage ?? ''}
                            placeholder="Ej. golpe en la defensa trasera"
                            required
                            disabled={disabled}
                            aria-invalid={Boolean(errors.arrival_damage)}
                            className={textareaClassName}
                        />
                        <InputError message={errors.arrival_damage} />
                    </div>
                    <DamagePhotoFields
                        requisitionId={requisitionId}
                        inspection={inspection}
                        moment="arrival"
                        max={maxDamagePhotos}
                        label="Fotos del daño"
                        errors={errors}
                        disabled={disabled}
                    />
                </>
            )}
        </div>
    );
}
