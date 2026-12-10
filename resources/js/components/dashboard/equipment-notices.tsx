import { Link } from '@inertiajs/react';
import { ArrowRight, ChevronRight } from 'lucide-react';
import { EquipmentIcon } from '@/components/equipment/equipment-icon';
import { countLabel } from '@/lib/users';
import { pending } from '@/routes/equipment';
import { show } from '@/routes/requisitions';
import type { EquipmentToConfirm, PendingEquipmentCounts } from '@/types';

/**
 * The equipment the signed-in user took and has not said what they were given.
 */
export function EquipmentToConfirmList({
    equipment,
}: {
    equipment: EquipmentToConfirm[];
}) {
    return (
        <section
            aria-labelledby="equipment-to-confirm-title"
            className="grid gap-3 rounded-xl border border-brand-orange/50 bg-brand-orange/5 p-4"
        >
            <h2
                id="equipment-to-confirm-title"
                className="flex items-center gap-2 font-semibold"
            >
                <EquipmentIcon className="size-5 text-brand-navy dark:text-brand-orange" />
                {equipment.length === 1
                    ? 'Confirma el equipo que te entregaron'
                    : `Confirma los ${equipment.length} equipos que te entregaron`}
            </h2>
            <ul className="grid gap-2">
                {equipment.map((loan) => (
                    <li key={loan.id}>
                        <Link
                            href={`${show.url(loan.requisition_id)}#equipos`}
                            className="flex items-center gap-3 rounded-lg border bg-card px-4 py-3 text-sm transition-colors hover:bg-muted/50"
                        >
                            <span className="grid min-w-0 flex-1 gap-0.5">
                                <span className="font-medium wrap-anywhere">
                                    {loan.equipment}
                                </span>
                                <span className="font-mono text-muted-foreground">
                                    {loan.number}
                                </span>
                            </span>
                            <ChevronRight className="size-4 shrink-0 text-muted-foreground" />
                        </Link>
                    </li>
                ))}
            </ul>
        </section>
    );
}

/**
 * What whoever looks after the equipment has to solve, in one line.
 */
export function PendingEquipmentLink({
    counts,
}: {
    counts: PendingEquipmentCounts;
}) {
    const texts = [
        counts.overdue > 0 && `${counts.overdue} sin regresar`,
        counts.unconfirmed > 0 &&
            countLabel(
                counts.unconfirmed,
                'entrega por aclarar',
                'entregas por aclarar',
            ),
        counts.toReplace > 0 && `${counts.toReplace} por reponer`,
        counts.toReview > 0 && `${counts.toReview} por revisar`,
    ].filter(Boolean);

    if (texts.length === 0) {
        return null;
    }

    return (
        <Link
            href={pending()}
            className="group flex items-center gap-3 rounded-xl border bg-card px-4 py-3.5 text-sm shadow-xs transition-colors outline-none hover:bg-muted/50 focus-visible:ring-2 focus-visible:ring-ring md:px-5"
        >
            <EquipmentIcon
                aria-hidden="true"
                className="size-5 shrink-0 text-muted-foreground"
            />
            <span className="flex-1">
                <span className="font-medium">Equipos:</span>{' '}
                {texts.join(' · ')}
            </span>
            <ArrowRight
                aria-hidden="true"
                className="size-4 shrink-0 text-muted-foreground"
            />
        </Link>
    );
}
