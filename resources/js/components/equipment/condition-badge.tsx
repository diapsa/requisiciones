import { CircleAlert, CircleCheck, CircleHelp, CircleX } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type { EquipmentCondition } from '@/types';

/**
 * Like a traffic light: green when it is fine, yellow when it is worn out, red when it is broken, and outlined in red
 * when it is lost. The icon tells them apart without the color.
 */
const appearances: Record<
    EquipmentCondition,
    { icon: LucideIcon; tone: string }
> = {
    good: {
        icon: CircleCheck,
        tone: 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300',
    },
    fair: {
        icon: CircleAlert,
        tone: 'bg-amber-500/20 text-amber-800 dark:text-amber-300',
    },
    poor: {
        icon: CircleX,
        tone: 'bg-red-500/15 text-red-700 dark:text-red-300',
    },
    missing: {
        icon: CircleHelp,
        tone: 'border-red-500/60 bg-red-500/15 font-semibold text-red-800 dark:border-red-400/50 dark:bg-red-400/20 dark:text-red-200',
    },
};

export function ConditionBadge({
    condition,
    label,
}: {
    condition: EquipmentCondition;
    label: string;
}) {
    const { icon: Icon, tone } = appearances[condition];

    return (
        <Badge
            variant="outline"
            className={cn('rounded-full border-transparent px-2.5', tone)}
        >
            <Icon aria-hidden="true" />
            {label}
        </Badge>
    );
}
