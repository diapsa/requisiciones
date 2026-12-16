import { FileCode2, FileText, FileUp, Sparkles, X } from 'lucide-react';
import { FileViewer } from '@/components/file-viewer';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useFileInput } from '@/hooks/use-file-input';
import { formatFileSize } from '@/lib/files';
import type { AcceptedFiles } from '@/lib/files';
import { cn } from '@/lib/utils';

const linkClassName =
    'font-medium text-foreground underline-offset-4 hover:underline pointer-coarse:py-2';

/**
 * The area to upload a file: drag it there, or press it to open the file picker (or the camera on a phone). Shows the
 * chosen file before sending it.
 */
export function FileField({
    id,
    name,
    label,
    accepted,
    hint = `${accepted.formats} de hasta ${accepted.maxMegabytes} MB.`,
    status,
    savedUrl,
    required = false,
    error,
    disabled,
    onFile,
}: {
    id: string;
    name: string;
    label: string;
    accepted: AcceptedFiles;
    hint?: string;
    status?: string | null;
    /** The file it already has, which a new one would replace. */
    savedUrl?: string | null;
    required?: boolean;
    error?: string;
    disabled: boolean;
    onFile?: (file: File | undefined) => void;
}) {
    const {
        selected,
        problem,
        isDraggingOver,
        openPicker,
        clear,
        inputProps,
        dropAreaProps,
    } = useFileInput(accepted, { disabled, onFile });
    const message = problem ?? error;
    const takesPhotos = accepted.types.some((type) =>
        type.startsWith('image/'),
    );

    return (
        <div className="grid min-w-0 content-start gap-2">
            <Label htmlFor={id} required={required}>
                {label}
            </Label>
            <div
                {...dropAreaProps}
                className={cn(
                    'relative rounded-lg border border-dashed border-input text-sm transition-colors has-[input:focus-visible]:border-ring has-[input:focus-visible]:ring-[3px] has-[input:focus-visible]:ring-ring/70',
                    selected && 'border-solid',
                    message && 'border-destructive',
                    isDraggingOver &&
                        'border-solid border-brand-orange bg-brand-orange/10',
                    disabled && 'pointer-events-none opacity-50',
                )}
            >
                {selected ? (
                    <ChosenFile
                        file={selected.file}
                        url={selected.url}
                        disabled={disabled}
                        onChange={openPicker}
                        onRemove={clear}
                    />
                ) : (
                    <label
                        htmlFor={id}
                        className="flex min-h-20 cursor-pointer items-center gap-3 rounded-lg px-4 py-3 transition-colors hover:bg-muted/50"
                    >
                        <FileUp className="size-5 shrink-0 text-muted-foreground" />
                        <span className="grid min-w-0 flex-1 gap-0.5">
                            <span className="font-medium">
                                {isDraggingOver ? (
                                    'Suéltalo aquí'
                                ) : (
                                    <>
                                        <span className="pointer-coarse:hidden">
                                            Arrastra el archivo aquí o haz clic
                                            para elegirlo
                                        </span>
                                        <span className="hidden pointer-coarse:inline">
                                            {takesPhotos
                                                ? 'Elige el archivo o toma una foto'
                                                : 'Elige el archivo'}
                                        </span>
                                    </>
                                )}
                            </span>
                            <span className="text-xs text-muted-foreground">
                                {hint}
                            </span>
                        </span>
                    </label>
                )}
                <input
                    {...inputProps}
                    id={id}
                    name={name}
                    required={required}
                    aria-invalid={Boolean(message)}
                    aria-describedby={message ? `${id}-error` : undefined}
                    className="sr-only"
                />
            </div>
            {savedUrl && !selected && (
                <p className="text-xs text-muted-foreground">
                    Ya tiene un archivo guardado; sube otro solo para
                    reemplazarlo.{' '}
                    <FileViewer url={savedUrl} title={label}>
                        <button type="button" className={linkClassName}>
                            Ver el guardado
                        </button>
                    </FileViewer>
                </p>
            )}
            {status && (
                <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
                    <Sparkles className="size-3.5 shrink-0" />
                    {status}
                </p>
            )}
            <InputError
                id={`${id}-error`}
                role="alert"
                message={message ?? undefined}
            />
        </div>
    );
}

/**
 * The file that is about to be sent, with its preview.
 */
function ChosenFile({
    file,
    url,
    disabled,
    onChange,
    onRemove,
}: {
    file: File;
    url: string;
    disabled: boolean;
    onChange: () => void;
    onRemove: () => void;
}) {
    const isImage = file.type.startsWith('image/');
    const canBeViewed = isImage || file.type === 'application/pdf';
    const Icon = canBeViewed ? FileText : FileCode2;
    const thumbnailClassName =
        'flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-md border bg-muted';
    const thumbnail = isImage ? (
        <img src={url} alt="" className="size-full object-cover" />
    ) : (
        <Icon className="size-6 text-muted-foreground" />
    );

    return (
        <div className="flex items-center gap-3 p-2">
            {canBeViewed ? (
                <FileViewer url={url} title={file.name} type={file.type}>
                    <button
                        type="button"
                        aria-label={`Ver ${file.name}`}
                        className={cn(
                            thumbnailClassName,
                            'cursor-zoom-in outline-none focus-visible:ring-[3px] focus-visible:ring-ring/70',
                        )}
                    >
                        {thumbnail}
                    </button>
                </FileViewer>
            ) : (
                <span className={thumbnailClassName}>{thumbnail}</span>
            )}
            <div className="grid min-w-0 flex-1 gap-0.5">
                <p className="line-clamp-2 font-medium wrap-anywhere">
                    {file.name}
                </p>
                <p className="flex flex-wrap items-center gap-x-3 text-xs text-muted-foreground">
                    {formatFileSize(file.size)}
                    {canBeViewed && (
                        <FileViewer
                            url={url}
                            title={file.name}
                            type={file.type}
                        >
                            <button type="button" className={linkClassName}>
                                Ver
                            </button>
                        </FileViewer>
                    )}
                    <button
                        type="button"
                        onClick={onChange}
                        disabled={disabled}
                        className={linkClassName}
                    >
                        Cambiar
                    </button>
                </p>
            </div>
            <Button
                type="button"
                variant="ghost"
                size="icon"
                onClick={onRemove}
                disabled={disabled}
                aria-label="Quitar el archivo"
                className="shrink-0 text-muted-foreground"
            >
                <X />
            </Button>
        </div>
    );
}

/**
 * How much of the files has been uploaded.
 */
export function UploadProgress({ percentage }: { percentage: number }) {
    return (
        <div
            role="progressbar"
            aria-label="Subiendo el archivo"
            aria-valuemin={0}
            aria-valuemax={100}
            aria-valuenow={percentage}
            className="h-1.5 overflow-hidden rounded-full bg-muted"
        >
            <div
                className="h-full bg-brand-orange transition-[width]"
                style={{ width: `${percentage}%` }}
            />
        </div>
    );
}
