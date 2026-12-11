import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type { ExpenseReportStatus } from '@/types';

/**
 * Gray while the requester fills it in, blue while it is reviewed, green once approved and red when rejected.
 */
const statusTones: Record<ExpenseReportStatus, string> = {
    draft: 'bg-muted text-muted-foreground',
    submitted:
        'bg-sky-500/10 text-sky-700 dark:bg-sky-400/15 dark:text-sky-300',
    approved:
        'bg-emerald-500/10 text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-300',
    rejected: 'bg-red-500/10 text-red-700 dark:bg-red-400/15 dark:text-red-300',
};

export function ExpenseReportStatusBadge({
    status,
    label,
}: {
    status: ExpenseReportStatus;
    label: string;
}) {
    return (
        <Badge
            variant="outline"
            className={cn(
                'gap-1.5 rounded-full border-transparent px-2.5 before:size-1.5 before:shrink-0 before:rounded-full before:bg-current',
                statusTones[status],
            )}
        >
            {label}
        </Badge>
    );
}
