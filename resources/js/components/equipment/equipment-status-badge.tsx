import { Badge } from '@/components/ui/badge';
import type { EquipmentStatus } from '@/types';

const tones: Record<EquipmentStatus, string> = {
    available:
        'bg-emerald-500/10 text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-300',
    out: 'bg-sky-500/10 text-sky-700 dark:bg-sky-400/15 dark:text-sky-300',
    unavailable:
        'bg-red-500/10 text-red-700 dark:bg-red-400/15 dark:text-red-300',
};

export function EquipmentStatusBadge({
    status,
    label,
}: {
    status: EquipmentStatus;
    label: string;
}) {
    return (
        <Badge variant="secondary" className={tones[status]}>
            {label}
        </Badge>
    );
}
