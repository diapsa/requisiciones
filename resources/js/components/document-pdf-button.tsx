import { FileDown } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useDocumentPdf } from '@/hooks/use-document-pdf';
import type { RouteDefinition } from '@/wayfinder';

/**
 * Downloads the PDF of a requisition or expense report; it takes a few seconds because it is generated on the queue.
 */
export function DocumentPdfButton({
    request,
}: {
    request: RouteDefinition<'post'>;
}) {
    const { generate, isGenerating } = useDocumentPdf(request);

    return (
        <Button
            type="button"
            variant="outline"
            onClick={() => void generate()}
            disabled={isGenerating}
        >
            {isGenerating ? <Spinner /> : <FileDown />}
            {isGenerating ? 'Generando PDF…' : 'Descargar PDF'}
        </Button>
    );
}
