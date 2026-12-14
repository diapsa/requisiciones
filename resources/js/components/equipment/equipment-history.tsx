import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { ConditionBadge } from '@/components/equipment/condition-badge';
import { SectionHeading } from '@/components/section-heading';
import { Button } from '@/components/ui/button';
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
import type { EquipmentCondition, EquipmentHistoryEvent } from '@/types';

/** The filter value for what happened to the equipment itself. */
const EQUIPMENT = 'equipment';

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

/** How many are shown before asking for the rest. */
const FIRST_EVENTS = 10;

const dateTimeFormatter = new Intl.DateTimeFormat('es-MX', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

/**
 * Everything that happened to an equipment or a vehicle and their articles: who, when, what changed and why.
 */
export function EquipmentHistory({
    events,
}: {
    events: EquipmentHistoryEvent[];
}) {
    const [subject, setSubject] = useState(ALL);
    const [showsAll, setShowsAll] = useState(false);
    /** Includes the articles already taken out; the latest name of each one. */
    const articles = new Map(
        [...events]
            .reverse()
            .flatMap(({ item_id, item_name }) =>
                item_id === null ? [] : [[String(item_id), item_name ?? '']],
            ),
    );
    const matching = events.filter(
        ({ item_id }) =>
            subject === ALL || subject === String(item_id ?? EQUIPMENT),
    );
    const visible = showsAll ? matching : matching.slice(0, FIRST_EVENTS);

    return (
        <section aria-labelledby="history-title" className="grid gap-3">
            <SectionHeading id="history-title" title="Historial">
                {articles.size > 0 && (
                    <div>
                        <Label htmlFor="history-subject" className="sr-only">
                            Ver el historial de
                        </Label>
                        <Select value={subject} onValueChange={setSubject}>
                            <SelectTrigger
                                id="history-subject"
                                className="max-w-56"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={ALL}>Todo</SelectItem>
                                {events.some(
                                    ({ item_id }) => item_id === null,
                                ) && (
                                    <SelectItem value={EQUIPMENT}>
                                        Solo el equipo
                                    </SelectItem>
                                )}
                                {[...articles].map(([id, name]) => (
                                    <SelectItem key={id} value={id}>
                                        {name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                )}
            </SectionHeading>
            {matching.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    Todavía no hay movimientos.
                </p>
            ) : (
                <ul className="divide-y rounded-xl border bg-card">
                    {visible.map((event) => (
                        <EventRow key={event.id} event={event} />
                    ))}
                </ul>
            )}
            {matching.length > visible.length && (
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    className="justify-self-start"
                    onClick={() => setShowsAll(true)}
                >
                    Ver los {matching.length} movimientos
                </Button>
            )}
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
