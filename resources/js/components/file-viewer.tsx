import { ExternalLink, FileX } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';

/**
 * Opens a file over the current page, without leaving it. The child is the button that opens it.
 */
export function FileViewer({
    url,
    title,
    type,
    children,
}: {
    url: string;
    title: string;
    /** The MIME type when it is already known; a saved file is asked for it. */
    type?: string;
    children: ReactNode;
}) {
    return (
        <Dialog>
            <DialogTrigger asChild>{children}</DialogTrigger>
            <DialogContent className="flex max-h-[calc(100dvh-2rem)] flex-col gap-0 overflow-hidden p-0 sm:max-w-4xl">
                <DialogHeader className="border-b py-4 pr-14 pl-6 text-left">
                    <DialogTitle className="text-base leading-snug wrap-anywhere">
                        {title}
                    </DialogTitle>
                    <DialogDescription className="sr-only">
                        Vista previa del archivo.
                    </DialogDescription>
                </DialogHeader>
                <div className="flex min-h-48 flex-1 items-center justify-center overflow-hidden bg-muted/40">
                    {type ? (
                        <FileContents url={url} title={title} type={type} />
                    ) : (
                        <SavedFileContents url={url} title={title} />
                    )}
                </div>
                <div className="flex justify-end border-t px-6 py-3">
                    <Button asChild variant="outline" size="sm">
                        <a href={url} target="_blank" rel="noreferrer">
                            <ExternalLink />
                            Abrir en otra pestaña
                        </a>
                    </Button>
                </div>
            </DialogContent>
        </Dialog>
    );
}

/**
 * Asks the server what the file is before showing it: its address does not say whether it is an image or a PDF.
 */
function SavedFileContents({ url, title }: { url: string; title: string }) {
    const [type, setType] = useState<string | null>(null);

    useEffect(() => {
        const request = new AbortController();

        fetch(url, { method: 'HEAD', signal: request.signal })
            .then((response) =>
                setType(
                    (response.ok && response.headers.get('Content-Type')) ||
                        'unavailable',
                ),
            )
            .catch(() => {
                if (!request.signal.aborted) {
                    setType('unavailable');
                }
            });

        return () => request.abort();
    }, [url]);

    return type === null ? (
        <Spinner className="size-6" />
    ) : (
        <FileContents url={url} title={title} type={type} />
    );
}

function FileContents({
    url,
    title,
    type,
}: {
    url: string;
    title: string;
    type: string;
}) {
    if (type.startsWith('image/')) {
        return (
            <img
                src={url}
                alt={title}
                className="max-h-[calc(100dvh-11rem)] max-w-full object-contain"
            />
        );
    }

    if (type.startsWith('application/pdf')) {
        /* Most phones cannot show a PDF inside a page. */
        return navigator.pdfViewerEnabled ? (
            <iframe
                src={url}
                title={title}
                className="h-[calc(100dvh-11rem)] w-full"
            />
        ) : (
            <p className="px-6 py-10 text-center text-sm text-muted-foreground">
                Este dispositivo no muestra los PDF aquí. Ábrelo en otra
                pestaña.
            </p>
        );
    }

    return (
        <div className="grid justify-items-center gap-3 px-6 py-10 text-center text-sm text-muted-foreground">
            <FileX className="size-8" />
            <p>No se pudo mostrar el archivo.</p>
        </div>
    );
}
