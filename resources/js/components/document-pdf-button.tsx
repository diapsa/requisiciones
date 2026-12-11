import { FileDown } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useDocumentPdf } from '@/hooks/use-document-pdf';
import { cn } from '@/lib/utils';
import type { RouteDefinition } from '@/wayfinder';

/**
 * Downloads the PDF of a requisition or expense report; it takes a few seconds because it is generated on the queue.
 * In a list it shows only the icon, and itemName tells screen readers which document it downloads.
 */
export function DocumentPdfButton({
    request,
    itemName,
    iconOnly = false,
    className,
}: {
    request: RouteDefinition<'post'>;
    itemName?: string;
    iconOnly?: boolean;
    className?: string;
}) {
    const { generate, isGenerating } = useDocumentPdf(request);

    if (iconOnly) {
        return (
            <Tooltip>
                <TooltipTrigger asChild>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        onClick={() => void generate()}
                        disabled={isGenerating}
                        className={cn('text-muted-foreground', className)}
                    >
                        {isGenerating ? <Spinner /> : <FileDown />}
                        <span className="sr-only">
                            {isGenerating
                                ? 'Generando PDF…'
                                : `Descargar PDF${itemName ? ` de ${itemName}` : ''}`}
                        </span>
                    </Button>
                </TooltipTrigger>
                <TooltipContent>
                    {isGenerating ? 'Generando PDF…' : 'Descargar PDF'}
                </TooltipContent>
            </Tooltip>
        );
    }

    return (
        <Button
            type="button"
            variant="outline"
            onClick={() => void generate()}
            disabled={isGenerating}
            className={className}
        >
            {isGenerating ? <Spinner /> : <FileDown />}
            {isGenerating ? 'Generando PDF…' : 'Descargar PDF'}
        </Button>
    );
}
