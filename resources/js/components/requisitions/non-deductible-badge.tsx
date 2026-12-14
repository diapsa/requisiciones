import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

/**
 * Marks an NC requisition: its expenses have no invoice and its deposit comes from another account of the company
 * (docs/reglas-de-negocio.md#requisiciones-nc). Says only "NC"; the full name is in the abbreviation.
 */
export function NonDeductibleBadge({ className }: { className?: string }) {
    return (
        <Badge
            variant="outline"
            className={cn(
                'rounded-full border-amber-600/40 bg-amber-500/10 px-2 font-sans text-amber-800 dark:border-amber-400/40 dark:bg-amber-400/15 dark:text-amber-300',
                className,
            )}
        >
            <abbr title="No comprobable" className="no-underline">
                NC
            </abbr>
        </Badge>
    );
}
