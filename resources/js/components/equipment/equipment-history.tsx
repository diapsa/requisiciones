import { Link, router, usePage } from '@inertiajs/react';
import { ConditionBadge } from '@/components/equipment/condition-badge';
import { Pagination } from '@/components/pagination';
import { SectionHeading } from '@/components/section-heading';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { ALL } from '@/lib/users';
import { show as showRequisition } from '@/routes/requisitions';
import type {
    EquipmentCondition,
    EquipmentHistoryEvent,
    HistorySubject,
    Paginated,
} from '@/types';

/** The history keeps the changes in words; these are the ones shown with their color, also as they were first called. */
const conditions: Record<string, EquipmentCondition> = {
    Bueno: 'good',
    Regular: 'fair',
    Malo: 'poor',
    Falta: 'missing',
    Buena: 'good',
    Media: 'fair',
    Mala: 'poor',
};

/** The field of the state, also as it was first called. */
const conditionFields = ['Estado', 'Condición'];

/** The history keeps the name the field had; the old ones are shown as they are called now. */
const renamedFields: Record<string, string> = { Condición: 'Estado' };

const dateTimeFormatter = new Intl.DateTimeFormat('es-MX', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

/**
 * Everything that happened to an equipment or a vehicle and their articles, the most recent first and a page at a
 * time: who, when, what changed and why. It can show only what happened to one part; the choice goes in the address.
 */
export function EquipmentHistory({
    events,
    subject,
    subjects,
}: {
    events: Paginated<EquipmentHistoryEvent>;
    subject: string | null;
    subjects: HistorySubject[];
}) {
    const { url } = usePage();
    const hasArticles = subjects.some(({ value }) => value !== 'equipment');

    function changeSubject(value: string) {
        const address = new URL(url, window.location.origin);
        address.searchParams.delete('history_page');

        if (value === ALL) {
            address.searchParams.delete('history');
        } else {
            address.searchParams.set('history', value);
        }

        router.get(
            `${address.pathname}${address.search}`,
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    return (
        <section
            id="history"
            aria-labelledby="history-title"
            className="grid scroll-mt-4 gap-3"
        >
            <SectionHeading id="history-title" title="Historial">
                {hasArticles && (
                    <div>
                        <Label htmlFor="history-subject" className="sr-only">
                            Ver el historial de
                        </Label>
                        <Select
                            value={subject ?? ALL}
                            onValueChange={changeSubject}
                        >
                            <SelectTrigger
                                id="history-subject"
                                className="max-w-56"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={ALL}>Todo</SelectItem>
                                {subjects.map((option) => (
                                    <SelectItem
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                )}
            </SectionHeading>
            {events.data.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    Todavía no hay movimientos.
                </p>
            ) : (
                <ul className="divide-y rounded-xl border bg-card">
                    {events.data.map((event) => (
                        <EventRow key={event.id} event={event} />
                    ))}
                </ul>
            )}
            <Pagination label="Páginas del historial" page={events} />
        </section>
    );
}

function ChangeValue({
    field,
    value,
}: {
    field: string;
    value: string | null;
}) {
    if (value === null) {
        return null;
    }

    return conditionFields.includes(field) && conditions[value] ? (
        <ConditionBadge condition={conditions[value]} label={value} />
    ) : (
        <span>{value}</span>
    );
}

function EventRow({ event }: { event: EquipmentHistoryEvent }) {
    return (
        <li className="grid gap-1 px-4 py-3 text-sm">
            <div className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                <p className="font-medium wrap-anywhere">
                    {event.type_label}
                    {event.item_name && (
                        <span className="font-normal text-muted-foreground">
                            {' '}
                            · {event.item_name}
                        </span>
                    )}
                </p>
                <p className="text-muted-foreground">
                    {event.user} ·{' '}
                    {dateTimeFormatter.format(new Date(event.created_at))}
                </p>
            </div>
            {event.changes.map((change) => (
                <p
                    key={change.field}
                    className="flex flex-wrap items-center gap-1.5 wrap-anywhere"
                >
                    {renamedFields[change.field] ?? change.field}:{' '}
                    <ChangeValue field={change.field} value={change.from} /> →{' '}
                    <ChangeValue field={change.field} value={change.to} />
                </p>
            ))}
            {event.reason && (
                <p className="wrap-anywhere whitespace-pre-line text-muted-foreground">
                    «{event.reason}»
                </p>
            )}
            {event.trip && (
                <p className="text-muted-foreground">
                    En el viaje de {event.trip.requester},{' '}
                    <Link
                        href={showRequisition(event.trip.requisition_id)}
                        className="font-mono underline underline-offset-4"
                    >
                        {event.trip.number}
                    </Link>
                </p>
            )}
        </li>
    );
}
