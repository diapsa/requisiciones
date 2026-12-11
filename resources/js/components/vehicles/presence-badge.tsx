import { CircleCheck, CircleX } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

/**
 * Whether the vehicle has an article: green when it does, red when it is missing.
 */
export function PresenceBadge({ isPresent }: { isPresent: boolean }) {
    const Icon = isPresent ? CircleCheck : CircleX;

    return (
        <Badge
            variant="outline"
            className={cn(
                'rounded-full border-transparent px-2.5',
                isPresent
                    ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                    : 'bg-red-500/15 text-red-700 dark:text-red-300',
            )}
        >
            <Icon aria-hidden="true" />
            {isPresent ? 'Sí' : 'No'}
        </Badge>
    );
}
