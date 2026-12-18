import type { LucideIcon } from 'lucide-react';
import {
    Camera,
    Car,
    CarFront,
    CircleCheck,
    Cog,
    Gauge,
    ImagePlus,
    LayoutPanelTop,
    PackageOpen,
    TriangleAlert,
    Undo2,
    X,
} from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import { show as shotPhoto } from '@/actions/App/Http/Controllers/VehicleInspectionShotController';
import { FileViewer } from '@/components/file-viewer';
import InputError from '@/components/input-error';
import { RequiredMark } from '@/components/ui/label';
import { useFileInput } from '@/hooks/use-file-input';
import { photoFiles } from '@/lib/files';
import { announceFormChange } from '@/lib/forms';
import { cn } from '@/lib/utils';
import type {
    InspectionMoment,
    VehicleInspectionDetail,
    VehicleInspectionOptions,
    VehicleInspectionShot,
} from '@/types';

type ShotOption = VehicleInspectionOptions['shots'][number];

/**
 * The drawing in an empty frame, so the shot can be recognized at a glance.
 */
const shotIcons: Record<string, { icon: LucideIcon; className?: string }> = {
    front: { icon: CarFront },
    rear: { icon: CarFront, className: 'opacity-70' },
    right_side: { icon: Car },
    left_side: { icon: Car, className: '-scale-x-100' },
    instrument_panel: { icon: Gauge },
    dashboard: { icon: LayoutPanelTop },
    trunk: { icon: PackageOpen },
    engine: { icon: Cog },
};

/**
 * Most phones send a request with this many files at most; the server takes no more.
 */
export const maxFilesPerSave = 20;

/**
 * How many new files a form is about to send, wherever they are in its data.
 */
export function countFiles(data: unknown): number {
    if (data instanceof File) {
        return data.size > 0 ? 1 : 0;
    }

    if (data instanceof FormData) {
        return countFiles([...data.values()]);
    }

    if (Array.isArray(data)) {
        return data.reduce<number>(
            (total, item) => total + countFiles(item),
            0,
        );
    }

    if (data !== null && typeof data === 'object') {
        return countFiles(Object.values(data));
    }

    return 0;
}

/**
 * The message shown instead of sending a form with more files than the server takes.
 */
export function tooManyFilesMessage(count: number): string {
    return `Son ${count} fotos nuevas y se pueden subir hasta ${maxFilesPerSave} a la vez. Guarda con menos fotos y agrega las demás después.`;
}

function shotUrl(
    requisitionId: number,
    inspectionId: number,
    shotId: number,
): string {
    return shotPhoto.url({
        requisition: requisitionId,
        vehicleInspection: inspectionId,
        shot: shotId,
    });
}

/**
 * A small photo that opens complete over the page.
 */
export function PhotoThumbnail({
    url,
    label,
    className,
}: {
    url: string;
    label: string;
    className?: string;
}) {
    return (
        <FileViewer url={url} title={`Foto de ${label}`} type="image/*">
            <button
                type="button"
                className={cn(
                    'ml-auto size-16 shrink-0 cursor-zoom-in overflow-hidden rounded-xl border bg-muted outline-none focus-visible:ring-[3px] focus-visible:ring-ring/70',
                    className,
                )}
            >
                <img
                    src={url}
                    alt={`Foto de ${label}`}
                    loading="lazy"
                    className="size-full object-cover"
                />
            </button>
        </FileViewer>
    );
}

/**
 * The photos of the vehicle the way an insurer asks for them: a frame per shot, with its name and how to take it,
 * that opens the camera of the phone and shows the photo before saving. The first time every shot is required; after
 * that a new photo replaces the saved one. The damage photos come after, in their own block.
 */
export function VehicleShotFields({
    requisitionId,
    inspection,
    moment,
    options,
    requiresShots,
    errors,
    disabled,
    onMissingCountChange,
}: {
    requisitionId: number;
    inspection: VehicleInspectionDetail;
    moment: InspectionMoment;
    options: VehicleInspectionOptions['shots'];
    requiresShots: boolean;
    errors: Record<string, string>;
    disabled: boolean;
    onMissingCountChange?: (count: number) => void;
}) {
    const saved = new Map(
        inspection.shots
            .filter((shot) => shot.moment === moment && shot.shot !== 'damage')
            .map((shot) => [shot.shot, shot]),
    );
    const [chosen, setChosen] = useState<Record<string, boolean>>({});
    const isTaken = (value: string) =>
        saved.has(value) || Boolean(chosen[value]);
    const takenCount = options.filter((option) => isTaken(option.value)).length;
    const missingCount = requiresShots ? options.length - takenCount : 0;
    const next = options.find((option) => !isTaken(option.value));
    const headingId = useId();

    useEffect(() => {
        onMissingCountChange?.(missingCount);
    }, [missingCount, onMissingCountChange]);

    return (
        <section aria-labelledby={headingId} className="grid gap-3">
            <div className="flex items-end justify-between px-1">
                <div className="grid gap-0.5">
                    <h3
                        id={headingId}
                        className="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                    >
                        Fotos del vehículo
                    </h3>
                    <p className="text-sm">
                        {requiresShots
                            ? 'Toma cada foto con la cámara del celular.'
                            : 'Toma una foto nueva solo si quieres cambiarla.'}
                    </p>
                </div>
                <span
                    className={cn(
                        'shrink-0 text-xs text-muted-foreground tabular-nums',
                        missingCount === 0 &&
                            takenCount > 0 &&
                            'font-medium text-emerald-700 dark:text-emerald-400',
                    )}
                >
                    {takenCount}/{options.length}
                </span>
            </div>
            <ol className="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                {options.map((option) => {
                    const savedShot = saved.get(option.value);

                    return (
                        <ShotTile
                            key={option.value}
                            option={option}
                            savedUrl={
                                savedShot
                                    ? shotUrl(
                                          requisitionId,
                                          inspection.id,
                                          savedShot.id,
                                      )
                                    : null
                            }
                            isRequired={requiresShots}
                            isNext={
                                requiresShots && next?.value === option.value
                            }
                            error={errors[`shots.${option.value}`]}
                            disabled={disabled}
                            onChosenChange={(isChosen) =>
                                setChosen((current) => ({
                                    ...current,
                                    [option.value]: isChosen,
                                }))
                            }
                        />
                    );
                })}
            </ol>
            {missingCount > 0 && (
                <p
                    aria-live="polite"
                    className="flex items-center gap-1.5 px-1 text-xs text-muted-foreground"
                >
                    <Camera className="size-3.5 shrink-0" />
                    {missingCount === 1
                        ? `Falta 1 foto: ${next?.label}.`
                        : `Faltan ${missingCount} fotos. Sigue con: ${next?.label}.`}
                </p>
            )}
        </section>
    );
}

/**
 * One shot: an empty frame with its name and how to take it, or the photo with a check once it is taken.
 */
function ShotTile({
    option,
    savedUrl,
    isRequired,
    isNext,
    error,
    disabled,
    onChosenChange,
}: {
    option: ShotOption;
    savedUrl: string | null;
    isRequired: boolean;
    isNext: boolean;
    error?: string;
    disabled: boolean;
    onChosenChange: (isChosen: boolean) => void;
}) {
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
        onFile: (file) => onChosenChange(file !== undefined),
    });
    const inputId = useId();
    const message = problem ?? error;
    const thumbnailUrl = selected?.url ?? savedUrl;
    const { icon: ShotIcon, className: iconClassName } = shotIcons[
        option.value
    ] ?? { icon: Camera };

    return (
        <li className="flex flex-col gap-1">
            <div {...dropAreaProps} className="relative flex flex-1 flex-col">
                <label
                    htmlFor={inputId}
                    className={cn(
                        'relative flex min-h-32 flex-1 cursor-pointer flex-col overflow-hidden rounded-2xl border-2 border-dashed border-input bg-card transition-[border-color,box-shadow,background-color] select-none focus-within:ring-[3px] focus-within:ring-ring/70 hover:bg-muted/50 active:scale-[0.99]',
                        thumbnailUrl && 'border-solid border-emerald-600/60',
                        isNext &&
                            !thumbnailUrl &&
                            'border-brand-orange bg-brand-orange/5 ring-[3px] ring-brand-orange/20',
                        message && 'border-destructive',
                        isDraggingOver &&
                            'border-solid border-brand-orange bg-brand-orange/10',
                        disabled && 'pointer-events-none opacity-50',
                    )}
                >
                    {thumbnailUrl ? (
                        <>
                            <img
                                src={thumbnailUrl}
                                alt={`Foto ${option.label.toLowerCase()}`}
                                className="absolute inset-0 size-full object-cover"
                            />
                            <span className="absolute inset-x-0 bottom-0 flex items-center gap-1.5 bg-linear-to-t from-black/80 to-transparent px-2.5 pt-7 pb-2 text-xs leading-tight font-semibold text-white">
                                <CircleCheck className="size-4 shrink-0 text-emerald-400" />
                                <span className="min-w-0 truncate">
                                    {option.label}
                                </span>
                            </span>
                            <span className="absolute top-2 left-2 inline-flex items-center gap-1 rounded-full bg-black/60 px-2 py-0.5 text-[11px] font-medium text-white">
                                <Camera className="size-3" />
                                Cambiar
                            </span>
                        </>
                    ) : (
                        <span className="flex flex-1 flex-col items-center justify-center gap-1 px-2.5 py-3 text-center">
                            <ShotIcon
                                className={cn(
                                    'size-7 text-muted-foreground',
                                    isNext && 'text-brand-orange',
                                    iconClassName,
                                )}
                            />
                            <span className="text-sm leading-tight font-semibold">
                                {option.label}
                                {isRequired && <RequiredMark />}
                            </span>
                            <span className="text-[11px] leading-snug text-muted-foreground">
                                {isDraggingOver ? 'Suéltala aquí' : option.hint}
                            </span>
                        </span>
                    )}
                    <input
                        {...inputProps}
                        id={inputId}
                        name={`shots[${option.value}]`}
                        capture="environment"
                        required={isRequired && !savedUrl}
                        aria-label={`Foto ${option.label.toLowerCase()}`}
                        aria-invalid={Boolean(message)}
                        className="sr-only"
                    />
                </label>
                {selected && (
                    <button
                        type="button"
                        onClick={clear}
                        disabled={disabled}
                        aria-label={`Quitar la foto ${option.label.toLowerCase()} elegida`}
                        className="absolute top-1.5 right-1.5 flex size-8 items-center justify-center rounded-full bg-black/60 text-white outline-none hover:bg-black/75 focus-visible:ring-[3px] focus-visible:ring-ring/70"
                    >
                        <X className="size-4" />
                    </button>
                )}
            </div>
            <InputError role="alert" message={message ?? undefined} />
        </li>
    );
}

/**
 * The photos of the damage the vehicle has, besides the required shots: the saved ones, which can be removed, and a
 * frame to add another until there are as many as allowed.
 */
export function DamagePhotoFields({
    requisitionId,
    inspection,
    moment,
    max,
    label,
    errors,
    disabled,
}: {
    requisitionId: number;
    inspection: VehicleInspectionDetail;
    moment: InspectionMoment;
    max: number;
    label: string;
    errors: Record<string, string>;
    disabled: boolean;
}) {
    const saved = inspection.shots.filter(
        (shot) => shot.moment === moment && shot.shot === 'damage',
    );
    const [removedIds, setRemovedIds] = useState<number[]>([]);
    const [filledKeys, setFilledKeys] = useState<number[]>([]);
    const nextKey = useRef(1);
    const [emptyKey, setEmptyKey] = useState(0);
    const count = saved.length - removedIds.length + filledKeys.length;
    /* One list, so the frame that just got a photo keeps it when a new empty frame comes after it. */
    const slotKeys = count < max ? [...filledKeys, emptyKey] : filledKeys;
    const error = Object.entries(errors).find(([key]) =>
        key.startsWith('damage_photos'),
    )?.[1];

    function changeRemoved(id: number, isRemoved: boolean) {
        setRemovedIds((current) =>
            isRemoved
                ? [...current, id]
                : current.filter((removedId) => removedId !== id),
        );
    }

    function changeSlot(key: number, file: File | undefined) {
        if (!file) {
            setFilledKeys((current) =>
                current.filter((filled) => filled !== key),
            );
        } else if (key === emptyKey) {
            setFilledKeys((current) => [...current, key]);
            setEmptyKey(nextKey.current++);
        }
    }

    return (
        <div className="grid gap-2">
            <p className="text-xs font-medium">
                {label}{' '}
                <span className="font-normal text-muted-foreground tabular-nums">
                    ({count}/{max})
                </span>
            </p>
            <ul className="grid grid-cols-3 gap-2 sm:grid-cols-6">
                {saved.map((shot, index) => {
                    const isRemoved = removedIds.includes(shot.id);

                    return (
                        <li key={shot.id} className="relative">
                            <PhotoThumbnail
                                url={shotUrl(
                                    requisitionId,
                                    inspection.id,
                                    shot.id,
                                )}
                                label={`daño ${index + 1}`}
                                className={cn(
                                    'ml-0 aspect-[4/3] size-auto w-full',
                                    isRemoved && 'opacity-30 grayscale',
                                )}
                            />
                            <button
                                type="button"
                                onClick={(event) => {
                                    announceFormChange(event);
                                    changeRemoved(shot.id, !isRemoved);
                                }}
                                disabled={
                                    disabled || (isRemoved && count >= max)
                                }
                                aria-label={
                                    isRemoved
                                        ? `Conservar la foto del daño ${index + 1}`
                                        : `Quitar la foto del daño ${index + 1}`
                                }
                                className="absolute top-1 right-1 flex size-7 items-center justify-center rounded-full bg-black/60 text-white outline-none hover:bg-black/75 focus-visible:ring-[3px] focus-visible:ring-ring/70 disabled:opacity-50"
                            >
                                {isRemoved ? (
                                    <Undo2 className="size-3.5" />
                                ) : (
                                    <X className="size-3.5" />
                                )}
                            </button>
                            {isRemoved && (
                                <input
                                    type="hidden"
                                    name="remove_damage_photos[]"
                                    value={shot.id}
                                />
                            )}
                        </li>
                    );
                })}
                {slotKeys.map((key) => (
                    <DamagePhotoSlot
                        key={key}
                        disabled={disabled}
                        onFile={(file) => changeSlot(key, file)}
                    />
                ))}
            </ul>
            {removedIds.length > 0 && (
                <p className="text-xs text-muted-foreground">
                    {removedIds.length === 1
                        ? 'Una foto se quitará al guardar.'
                        : `${removedIds.length} fotos se quitarán al guardar.`}
                </p>
            )}
            <InputError role="alert" message={error} />
        </div>
    );
}

/**
 * A frame that opens the camera to add a damage photo and, once it has one, shows it with a button to take it out.
 */
function DamagePhotoSlot({
    disabled,
    onFile,
}: {
    disabled: boolean;
    onFile: (file: File | undefined) => void;
}) {
    const {
        selected,
        problem,
        isDraggingOver,
        clear,
        inputProps,
        dropAreaProps,
    } = useFileInput(photoFiles, { disabled, shrink: true, onFile });
    const inputId = useId();

    return (
        <li className="grid content-start gap-1">
            <div {...dropAreaProps} className="relative">
                <label
                    htmlFor={inputId}
                    className={cn(
                        'relative flex aspect-[4/3] cursor-pointer flex-col items-center justify-center gap-1 overflow-hidden rounded-xl border-2 border-dashed border-input bg-card px-1 text-center text-[11px] leading-tight font-medium text-muted-foreground transition-colors focus-within:ring-[3px] focus-within:ring-ring/70 hover:bg-muted/50',
                        selected && 'border-solid border-amber-500/70',
                        problem && 'border-destructive',
                        isDraggingOver &&
                            'border-solid border-brand-orange bg-brand-orange/10',
                        disabled && 'pointer-events-none opacity-50',
                    )}
                >
                    {selected ? (
                        <img
                            src={selected.url}
                            alt="Foto del daño"
                            className="absolute inset-0 size-full object-cover"
                        />
                    ) : (
                        <>
                            <ImagePlus className="size-5" />
                            {isDraggingOver ? 'Suéltala aquí' : 'Agregar foto'}
                        </>
                    )}
                    <input
                        {...inputProps}
                        id={inputId}
                        name={selected ? 'damage_photos[]' : undefined}
                        capture="environment"
                        aria-label="Agregar una foto del daño"
                        className="sr-only"
                    />
                </label>
                {selected && (
                    <button
                        type="button"
                        onClick={clear}
                        disabled={disabled}
                        aria-label="Quitar la foto del daño elegida"
                        className="absolute top-1 right-1 flex size-7 items-center justify-center rounded-full bg-black/60 text-white outline-none hover:bg-black/75 focus-visible:ring-[3px] focus-visible:ring-ring/70"
                    >
                        <X className="size-3.5" />
                    </button>
                )}
            </div>
            <InputError role="alert" message={problem ?? undefined} />
        </li>
    );
}

/**
 * The photos of the vehicle for whoever only looks at the inspection: each shot with the photo taken when it left next
 * to the one taken when it came back, and then the damage it already had when it left. Nothing when no photo was taken,
 * as in the inspections filled in before they were asked for.
 */
export function VehicleShotsSummary({
    requisitionId,
    inspection,
    options,
}: {
    requisitionId: number;
    inspection: VehicleInspectionDetail;
    options: VehicleInspectionOptions['shots'];
}) {
    const find = (moment: InspectionMoment, value: string) =>
        inspection.shots.find(
            (shot) => shot.moment === moment && shot.shot === value,
        );
    const rows = options
        .map((option) => ({
            option,
            departure: find('departure', option.value),
            arrival: find('arrival', option.value),
        }))
        .filter((row) => row.departure || row.arrival);
    const departureDamage = inspection.shots.filter(
        (shot) => shot.moment === 'departure' && shot.shot === 'damage',
    );

    if (rows.length === 0 && departureDamage.length === 0) {
        return null;
    }

    return (
        <section className="grid gap-2">
            <h3 className="px-1 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                Fotos del vehículo
            </h3>
            {rows.length > 0 && (
                <div className="grid gap-x-4 gap-y-3 rounded-2xl border bg-card p-3 sm:grid-cols-2">
                    {/* On a computer two shots go side by side, so the column names go over each one. */}
                    {[0, 1].map((column) => (
                        <div
                            key={column}
                            aria-hidden={column === 1}
                            className={cn(
                                'grid grid-cols-2 gap-2 text-xs font-medium text-muted-foreground',
                                column === 1 && 'hidden sm:grid',
                            )}
                        >
                            <span>Al salir</span>
                            <span>Al regresar</span>
                        </div>
                    ))}
                    {rows.map(({ option, departure, arrival }) => (
                        <figure key={option.value} className="grid gap-1.5">
                            <figcaption className="text-sm font-medium">
                                {option.label}
                            </figcaption>
                            <div className="grid grid-cols-2 gap-2">
                                {[
                                    { shot: departure, moment: 'al salir' },
                                    { shot: arrival, moment: 'al regresar' },
                                ].map(({ shot, moment }) =>
                                    shot ? (
                                        <PhotoThumbnail
                                            key={moment}
                                            url={shotUrl(
                                                requisitionId,
                                                inspection.id,
                                                shot.id,
                                            )}
                                            label={`${option.label.toLowerCase()} ${moment}`}
                                            className="ml-0 aspect-[4/3] size-auto w-full"
                                        />
                                    ) : (
                                        <span
                                            key={moment}
                                            className="aspect-[4/3] rounded-xl border border-dashed bg-muted/40"
                                        />
                                    ),
                                )}
                            </div>
                        </figure>
                    ))}
                </div>
            )}
            {departureDamage.length > 0 && (
                <DamagePhotoList
                    requisitionId={requisitionId}
                    inspectionId={inspection.id}
                    title="Daños que ya tenía al salir"
                    photos={departureDamage}
                />
            )}
        </section>
    );
}

/**
 * Saved damage photos in a row of thumbnails.
 */
export function DamagePhotoList({
    requisitionId,
    inspectionId,
    title,
    photos,
}: {
    requisitionId: number;
    inspectionId: number;
    title?: string;
    photos: VehicleInspectionShot[];
}) {
    return (
        <div className="grid gap-1.5">
            {title && (
                <p className="flex items-center gap-1.5 px-1 text-xs font-medium text-muted-foreground">
                    <TriangleAlert className="size-3.5" />
                    {title}
                </p>
            )}
            <ul className="flex flex-wrap gap-2">
                {photos.map((photo, index) => (
                    <li key={photo.id}>
                        <PhotoThumbnail
                            url={shotUrl(requisitionId, inspectionId, photo.id)}
                            label={`daño ${index + 1}`}
                            className="ml-0"
                        />
                    </li>
                ))}
            </ul>
        </div>
    );
}
