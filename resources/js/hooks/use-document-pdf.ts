import { useHttp } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { show } from '@/routes/document-exports';
import type { RouteDefinition } from '@/wayfinder';

/**
 * What the server answers while the PDF is generated on the queue.
 */
type DocumentExportStatus = {
    status: 'pending' | 'processing' | 'completed' | 'failed';
    is_finished: boolean;
    error: string | null;
    download_url: string | null;
};

const pollEveryMilliseconds = 2000;

/** Three minutes: the job gives up after two attempts of up to two minutes. */
const maxAttempts = 90;

const failedMessage = 'No se pudo generar el PDF. Intenta de nuevo.';

function wait(milliseconds: number): Promise<void> {
    return new Promise((resolve) => window.setTimeout(resolve, milliseconds));
}

/**
 * Ask for a PDF, wait while the queue generates it and download it when it is ready.
 */
export function useDocumentPdf(request: RouteDefinition<'post'>): {
    generate: () => Promise<void>;
    isGenerating: boolean;
} {
    const { submit } = useHttp();
    const [isGenerating, setIsGenerating] = useState(false);

    async function generate(): Promise<void> {
        setIsGenerating(true);

        try {
            const { id } = (await submit(request)) as { id: number };

            for (let attempt = 0; attempt < maxAttempts; attempt++) {
                await wait(pollEveryMilliseconds);

                const result = (await submit(show(id))) as DocumentExportStatus;

                if (result.download_url) {
                    window.location.assign(result.download_url);

                    return;
                }

                if (result.is_finished) {
                    toast.error(result.error ?? failedMessage);

                    return;
                }
            }

            toast.error(
                'El PDF está tardando más de lo normal. Intenta de nuevo en unos minutos.',
            );
        } catch {
            toast.error(failedMessage);
        } finally {
            setIsGenerating(false);
        }
    }

    return { generate, isGenerating };
}
