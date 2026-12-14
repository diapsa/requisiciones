import {
    ClipboardCheck,
    PackageCheck,
    PackageOpen,
    Pencil,
} from 'lucide-react';
import { useState } from 'react';
import { BookingNotes } from '@/components/booking-notes';
import { EquipmentIcon } from '@/components/equipment/equipment-icon';
import { ChooseEquipmentDialog } from '@/components/equipment/choose-equipment-dialog';
import { ConditionBadge } from '@/components/equipment/condition-badge';
import { ConfirmEquipmentDialog } from '@/components/equipment/confirm-equipment-dialog';
import { HandOutEquipmentDialog } from '@/components/equipment/hand-out-equipment-dialog';
import { ReceiveEquipmentDialog } from '@/components/equipment/receive-equipment-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { countLabel, formatShortDate } from '@/lib/users';
import { cn } from '@/lib/utils';
import type {
    Booking,
    EquipmentConditionOption,
    RequisitionEquipmentLoan,
    RequisitionEquipmentOption,
    TripDates,
} from '@/types';

const tones: Record<RequisitionEquipmentLoan['status'], string> = {
    requested:
        'bg-amber-500/15 text-amber-800 dark:bg-amber-400/15 dark:text-amber-300',
    out: 'bg-sky-500/10 text-sky-700 dark:bg-sky-400/15 dark:text-sky-300',
    returned:
        'bg-emerald-500/10 text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-300',
};

/**
 * The equipment of the trip (docs/reglas-de-negocio.md#equipos). The requester chooses it and confirms what they were
 * given; whoever looks after the equipment hands it out and receives it back here.
 */
export function RequisitionEquipmentCard({
    requisitionId,
    trip,
    requester,
    loans,
    options,
    conditions,
}: {
    requisitionId: number;
    trip: TripDates;
    requester: string | null;
    loans: RequisitionEquipmentLoan[];
    /** Null when the equipment cannot be chosen. */
    options: RequisitionEquipmentOption[] | null;
    conditions: EquipmentConditionOption[];
}) {
    const [isChoosing, setIsChoosing] = useState(false);
    const [openLoanId, setOpenLoanId] = useState<number | null>(null);
    const openLoan = loans.find(({ id }) => id === openLoanId);
    const close = () => setOpenLoanId(null);

    return (
        <Card id="equipos" className="scroll-mt-20">
            <CardHeader className="flex-row flex-wrap items-center justify-between gap-3">
                <h2 className="flex items-center gap-2 font-semibold">
                    <EquipmentIcon className="size-5 text-muted-foreground" />
                    Equipos
                </h2>
                {options && options.length > 0 && (
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => setIsChoosing(true)}
                        aria-haspopup="dialog"
                    >
                        <Pencil />
                        {loans.length === 0
                            ? 'Asignar equipos'
                            : 'Cambiar equipos'}
                    </Button>
                )}
            </CardHeader>
            <CardContent>
                {loans.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Asigna los equipos de trabajo que se lleva{' '}
                        {requester ?? 'quien solicitó el viaje'}.
                    </p>
                ) : (
                    <ul className="grid gap-3">
                        {loans.map((loan) => (
                            <LoanRow
                                key={loan.id}
                                loan={loan}
                                trip={trip}
                                bookings={
                                    loan.status === 'requested'
                                        ? (options?.find(
                                              ({ id }) =>
                                                  id === loan.equipment.id,
                                          )?.bookings ?? [])
                                        : []
                                }
                                requester={requester}
                                onOpen={() => setOpenLoanId(loan.id)}
                            />
                        ))}
                    </ul>
                )}
            </CardContent>

            {options && (
                <ChooseEquipmentDialog
                    open={isChoosing}
                    onOpenChange={setIsChoosing}
                    requisitionId={requisitionId}
                    trip={trip}
                    options={options}
                    loans={loans}
                />
            )}
            {openLoan?.can_hand_out && (
                <HandOutEquipmentDialog
                    open
                    onOpenChange={close}
                    loan={openLoan}
                    conditions={conditions}
                    requester={requester}
                />
            )}
            {openLoan?.can_confirm && (
                <ConfirmEquipmentDialog
                    open
                    onOpenChange={close}
                    loan={openLoan}
                />
            )}
            {openLoan?.can_receive && (
                <ReceiveEquipmentDialog
                    open
                    onOpenChange={close}
                    loan={openLoan}
                    conditions={conditions}
                    requester={requester}
                />
            )}
        </Card>
    );
}

function LoanRow({
    loan,
    trip,
    bookings,
    requester,
    onOpen,
}: {
    loan: RequisitionEquipmentLoan;
    trip: TripDates;
    bookings: Booking[];
    requester: string | null;
    onOpen: () => void;
}) {
    const { equipment } = loan;
    /** What came back bad or did not come back. */
    const problems = loan.items.filter(
        ({ condition_in }) =>
            condition_in === 'poor' || condition_in === 'missing',
    );

    return (
        <li className="grid gap-3 rounded-lg border px-4 py-3 text-sm">
            <div className="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                <div className="grid min-w-0 gap-0.5">
                    <p className="font-medium wrap-anywhere">
                        {equipment.name}{' '}
                        <span className="font-normal text-muted-foreground">
                            {equipment.description}
                        </span>
                    </p>
                    <div className="flex flex-wrap items-center gap-x-2 gap-y-1 wrap-anywhere text-muted-foreground">
                        <p>{loanSummary(loan)}</p>
                        {loan.return_condition && (
                            <ConditionBadge
                                condition={loan.return_condition}
                                label={loan.return_condition_label ?? ''}
                            />
                        )}
                    </div>
                </div>
                <Badge
                    variant="secondary"
                    className={cn('shrink-0', tones[loan.status])}
                >
                    {loan.status_label}
                </Badge>
            </div>

            <BookingNotes bookings={bookings} trip={trip} />

            <ConfirmationNote loan={loan} requester={requester} />

            {problems.length > 0 && (
                <ul className="grid gap-1 rounded-md border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-amber-900 dark:text-amber-100">
                    {problems.map((item) => (
                        <li
                            key={item.id}
                            className="flex flex-wrap items-center gap-x-2 gap-y-1 wrap-anywhere"
                        >
                            <span className="font-medium">{item.name}</span>
                            {item.condition_in && (
                                <ConditionBadge
                                    condition={item.condition_in}
                                    label={item.condition_in_label ?? ''}
                                />
                            )}
                            {item.comment}
                        </li>
                    ))}
                </ul>
            )}
            {loan.return_notes && (
                <p className="wrap-anywhere whitespace-pre-line">
                    {loan.return_notes}
                </p>
            )}

            {loan.status === 'requested' && !equipment.is_available && (
                <p className="text-amber-700 dark:text-amber-300">
                    Por ahora no está disponible.
                </p>
            )}
            {loan.can_hand_out && equipment.is_available && (
                <Button
                    type="button"
                    size="sm"
                    className="justify-self-start"
                    onClick={onOpen}
                    aria-haspopup="dialog"
                >
                    <PackageOpen />
                    Entregar
                </Button>
            )}
            {loan.can_confirm && (
                <Button
                    type="button"
                    size="sm"
                    className="justify-self-start"
                    onClick={onOpen}
                    aria-haspopup="dialog"
                >
                    <ClipboardCheck />
                    Confirmar lo que recibí
                </Button>
            )}
            {loan.can_receive && (
                <Button
                    type="button"
                    size="sm"
                    className="justify-self-start"
                    onClick={onOpen}
                    aria-haspopup="dialog"
                >
                    <PackageCheck />
                    Recibir
                </Button>
            )}
        </li>
    );
}

/**
 * What whoever took the equipment says about what they were given.
 */
function ConfirmationNote({
    loan,
    requester,
}: {
    loan: RequisitionEquipmentLoan;
    requester: string | null;
}) {
    if (loan.confirmed_at === null) {
        return loan.status === 'out' && !loan.can_confirm ? (
            <p className="text-amber-700 dark:text-amber-300">
                {requester} todavía no confirma qué recibió.
            </p>
        ) : null;
    }

    const notReceived = loan.items.filter(
        ({ was_received }) => was_received === false,
    );

    return (
        <div
            className={cn(
                'grid gap-1 wrap-anywhere',
                notReceived.length > 0
                    ? 'rounded-md border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-amber-900 dark:text-amber-100'
                    : 'text-muted-foreground',
            )}
        >
            <p>
                {notReceived.length > 0
                    ? `${requester} dice que no recibió: ${notReceived.map(({ name }) => name).join(', ')}.`
                    : `${requester} confirmó el ${formatShortDate(loan.confirmed_at)} que lo recibió completo.`}
            </p>
            {loan.confirmation_notes && <p>«{loan.confirmation_notes}»</p>}
        </div>
    );
}

/**
 * Where the equipment is kept before it leaves; afterwards, who handed it out or received it.
 */
function loanSummary(loan: RequisitionEquipmentLoan): string {
    if (loan.handed_out_at === null) {
        return [
            loan.equipment.serial_number &&
                `Serie ${loan.equipment.serial_number}`,
            loan.equipment.city,
            loan.equipment.place,
        ]
            .filter(Boolean)
            .join(' · ');
    }

    if (loan.returned_at === null) {
        return `${loan.handed_out_by} lo entregó el ${formatShortDate(loan.handed_out_at)} con ${countLabel(loan.items.length, 'artículo', 'artículos')}`;
    }

    return `${loan.received_by} lo recibió el ${formatShortDate(loan.returned_at)}`;
}
