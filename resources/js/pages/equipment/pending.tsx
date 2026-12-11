import { Head, Link } from '@inertiajs/react';
import { CircleCheck } from 'lucide-react';
import type { ReactNode } from 'react';
import { destroy as retireArticle } from '@/actions/App/Http/Controllers/EquipmentItemController';
import { store as replaceArticle } from '@/actions/App/Http/Controllers/EquipmentReplacementController';
import { EmptyState } from '@/components/empty-state';
import {
    ReplaceArticleButton,
    RetireArticleButton,
} from '@/components/equipment/article-actions';
import { ConditionBadge } from '@/components/equipment/condition-badge';
import { articleLabel } from '@/components/equipment/equipment-check';
import { EquipmentTabs } from '@/components/equipment/equipment-tabs';
import { PageHeader } from '@/components/page-header';
import { SectionHeading } from '@/components/section-heading';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/catalogs';
import { formatShortDate } from '@/lib/users';
import { index, pending, show } from '@/routes/equipment';
import { show as showRequisition } from '@/routes/requisitions';
import type {
    EquipmentToReplace,
    EquipmentToReview,
    OverdueEquipment,
    UnconfirmedEquipment,
} from '@/types';

/**
 * What whoever looks after the equipment has to solve: what broke or got lost, what has not come back, what nobody
 * confirmed and what nobody has looked for in a while.
 */
export default function PendingEquipment({
    toReplace,
    overdue,
    unconfirmed,
    toReview,
}: {
    toReplace: EquipmentToReplace[];
    overdue: OverdueEquipment[];
    unconfirmed: UnconfirmedEquipment[];
    toReview: EquipmentToReview[];
}) {
    const isEmpty =
        toReplace.length +
            overdue.length +
            unconfirmed.length +
            toReview.length ===
        0;

    return (
        <>
            <Head title="Pendientes de equipos" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Equipos"
                    description="Lo que falta, lo que está dañado y lo que no ha regresado."
                />
                <EquipmentTabs />

                {isEmpty && (
                    <EmptyState
                        icon={CircleCheck}
                        tone="done"
                        title="No hay pendientes"
                        description="No falta nada, todo regresó a tiempo y las revisiones están al día."
                    />
                )}

                <PendingSection
                    id="overdue"
                    title="No han regresado"
                    count={overdue.length}
                >
                    {overdue.map((loan) => (
                        <PendingRow
                            key={loan.id}
                            title={loan.equipment}
                            action={<LoanLink loan={loan} />}
                        >
                            <p>Lo tiene {loan.requester}.</p>
                            <p>
                                El viaje terminó el {formatDate(loan.ends_on)}.
                            </p>
                        </PendingRow>
                    ))}
                </PendingSection>

                <PendingSection
                    id="unconfirmed"
                    title="Entregas por aclarar"
                    count={unconfirmed.length}
                >
                    {unconfirmed.map((loan) => (
                        <PendingRow
                            key={loan.id}
                            title={loan.equipment}
                            action={<LoanLink loan={loan} />}
                        >
                            <p>
                                {loan.is_confirmed
                                    ? `${loan.requester} dice que no recibió: ${loan.not_received.join(', ')}.`
                                    : `${loan.requester} todavía no confirma qué recibió.`}
                            </p>
                            {loan.is_confirmed && loan.notes && (
                                <p>«{loan.notes}»</p>
                            )}
                            <p>
                                Lo entregó {loan.handed_out_by} el{' '}
                                {formatShortDate(loan.handed_out_at)}.
                            </p>
                        </PendingRow>
                    ))}
                </PendingSection>

                <PendingSection
                    id="to-replace"
                    title="Faltan o están en mala condición"
                    count={toReplace.length}
                >
                    {toReplace.map((entry) => (
                        <PendingRow
                            key={`${entry.equipment_id}-${entry.item?.id}`}
                            title={
                                entry.item
                                    ? articleLabel(entry.item)
                                    : entry.equipment
                            }
                            badge={
                                <ConditionBadge
                                    condition={entry.condition}
                                    label={entry.condition_label}
                                />
                            }
                            action={
                                entry.item ? (
                                    <>
                                        <ReplaceArticleButton
                                            item={entry.item}
                                            form={replaceArticle.form({
                                                equipment: entry.equipment_id,
                                                item: entry.item.id,
                                            })}
                                        />
                                        <RetireArticleButton
                                            item={entry.item}
                                            form={retireArticle.form({
                                                equipment: entry.equipment_id,
                                                item: entry.item.id,
                                            })}
                                        />
                                    </>
                                ) : (
                                    <EquipmentLink id={entry.equipment_id}>
                                        Ver equipo
                                    </EquipmentLink>
                                )
                            }
                        >
                            {entry.item && (
                                <p>
                                    De{' '}
                                    <Link
                                        href={show(entry.equipment_id)}
                                        className="underline underline-offset-4"
                                    >
                                        {entry.equipment}
                                    </Link>
                                    {entry.item.serial_number &&
                                        ` · Serie ${entry.item.serial_number}`}
                                </p>
                            )}
                            <p>
                                {entry.last_trip ? (
                                    <>
                                        Lo tuvo por última vez{' '}
                                        {entry.last_trip.requester}
                                        {entry.last_trip.was_received ===
                                            false &&
                                            ' (dice que no lo recibió)'}
                                        ,{' '}
                                        <Link
                                            href={showRequisition(
                                                entry.last_trip.requisition_id,
                                            )}
                                            className="font-mono underline underline-offset-4"
                                        >
                                            {entry.last_trip.number}
                                        </Link>
                                    </>
                                ) : (
                                    'Nunca ha salido a un viaje.'
                                )}
                            </p>
                            {entry.report && (
                                <p>
                                    Lo reportó {entry.report.user} el{' '}
                                    {formatShortDate(entry.report.on)}
                                    {entry.report.reason &&
                                        `: «${entry.report.reason}»`}
                                </p>
                            )}
                        </PendingRow>
                    ))}
                </PendingSection>

                <PendingSection
                    id="to-review"
                    title="Sin revisar en más de 30 días"
                    count={toReview.length}
                >
                    {toReview.map((equipment) => (
                        <PendingRow
                            key={equipment.id}
                            title={equipment.name}
                            action={
                                <EquipmentLink id={equipment.id}>
                                    Revisar
                                </EquipmentLink>
                            }
                        >
                            <p>
                                {equipment.city} · {equipment.place}
                            </p>
                            <p>
                                {equipment.reviewed_at
                                    ? `Última revisión: ${formatShortDate(equipment.reviewed_at)}`
                                    : 'Nunca se ha revisado.'}
                            </p>
                        </PendingRow>
                    ))}
                </PendingSection>
            </div>
        </>
    );
}

function PendingSection({
    id,
    title,
    count,
    children,
}: {
    id: string;
    title: string;
    count: number;
    children: ReactNode;
}) {
    if (count === 0) {
        return null;
    }

    return (
        <section aria-labelledby={id} className="grid gap-3">
            <SectionHeading id={id} title={title} count={count} />
            <ul className="divide-y rounded-xl border bg-card">{children}</ul>
        </section>
    );
}

function PendingRow({
    title,
    badge,
    action,
    children,
}: {
    title: string;
    badge?: ReactNode;
    action: ReactNode;
    children: ReactNode;
}) {
    return (
        <li className="flex flex-col gap-3 px-4 py-3 text-sm sm:flex-row sm:items-center">
            <div className="grid min-w-0 flex-1 gap-0.5 wrap-anywhere text-muted-foreground">
                <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <p className="font-medium text-foreground">{title}</p>
                    {badge}
                </div>
                {children}
            </div>
            <div className="flex shrink-0 items-center gap-1">{action}</div>
        </li>
    );
}

function LoanLink({ loan }: { loan: OverdueEquipment }) {
    return (
        <Button asChild variant="outline" size="sm">
            <Link href={`${showRequisition.url(loan.requisition_id)}#equipos`}>
                Ver requisición
                <span className="sr-only"> {loan.number}</span>
            </Link>
        </Button>
    );
}

function EquipmentLink({ id, children }: { id: number; children: ReactNode }) {
    return (
        <Button asChild variant="outline" size="sm">
            <Link href={show(id)}>{children}</Link>
        </Button>
    );
}

PendingEquipment.layout = {
    breadcrumbs: [
        { title: 'Equipos', href: index() },
        { title: 'Pendientes', href: pending() },
    ],
};
