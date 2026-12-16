import { Link } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { NonDeductibleBadge } from '@/components/requisitions/non-deductible-badge';
import { formatCurrency } from '@/lib/catalogs';
import { show } from '@/routes/requisitions';
import type { PendingSettlement } from '@/types';

/**
 * Who owes whom, in words: a positive balance comes back from the employee, a negative one DIAPSA pays out. When the
 * requester already registered the refund, what is left is to check it.
 */
function SettlementBadge({
    balance,
    refundToReview,
}: {
    balance: string;
    refundToReview: string | null;
}) {
    const amount = Number(balance);

    if (amount > 0) {
        return (
            <Badge
                variant="outline"
                className="border-transparent bg-amber-500/10 text-amber-700 dark:bg-amber-400/15 dark:text-amber-300"
            >
                El empleado regresa {formatCurrency(balance)}
            </Badge>
        );
    }

    if (amount < 0) {
        return (
            <Badge
                variant="outline"
                className="border-transparent bg-sky-500/10 text-sky-700 dark:bg-sky-400/15 dark:text-sky-300"
            >
                DIAPSA reembolsa {formatCurrency(String(-amount))}
            </Badge>
        );
    }

    if (refundToReview !== null) {
        return (
            <Badge
                variant="outline"
                className="border-transparent bg-amber-500/10 text-amber-700 dark:bg-amber-400/15 dark:text-amber-300"
            >
                Devolución de {formatCurrency(refundToReview)} por revisar
            </Badge>
        );
    }

    return (
        <Badge
            variant="outline"
            className="border-transparent bg-emerald-500/10 text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-300"
        >
            Cuadrada, lista para cerrar
        </Badge>
    );
}

/**
 * Requisitions with an approved expense report whose balance the manager has to settle and close.
 */
export function PendingSettlementsList({
    settlements,
}: {
    settlements: PendingSettlement[];
}) {
    return (
        <div className="@container overflow-hidden rounded-xl border bg-card shadow-xs">
            <ul aria-label="Saldos por liquidar" className="divide-y">
                {settlements.map((settlement) => (
                    <li
                        key={settlement.id}
                        className="grid gap-x-5 gap-y-3 px-4 py-4 text-sm @3xl:grid-cols-[minmax(0,1fr)_15rem_auto_auto] @3xl:items-center @3xl:px-5"
                    >
                        <div className="grid min-w-0 gap-0.5">
                            <p className="truncate font-semibold">
                                {settlement.requester}
                            </p>
                            <p className="flex min-w-0 items-center gap-1.5">
                                <span className="truncate font-mono text-xs text-muted-foreground">
                                    {settlement.number}
                                </span>
                                {settlement.is_deductible === false && (
                                    <NonDeductibleBadge className="shrink-0" />
                                )}
                            </p>
                            {settlement.project && (
                                <p className="truncate text-muted-foreground">
                                    {settlement.project.name}
                                </p>
                            )}
                        </div>
                        <dl className="grid grid-cols-2 gap-3">
                            <div>
                                <dt className="text-xs text-muted-foreground">
                                    Anticipos
                                </dt>
                                <dd className="font-medium tabular-nums">
                                    {formatCurrency(settlement.advances)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-muted-foreground">
                                    Gastos aprobados
                                </dt>
                                <dd className="font-medium tabular-nums">
                                    {formatCurrency(
                                        settlement.approved_expenses,
                                    )}
                                </dd>
                            </div>
                        </dl>
                        <div className="@3xl:w-60">
                            <SettlementBadge
                                balance={settlement.pending_balance}
                                refundToReview={settlement.refund_to_review}
                            />
                        </div>
                        <Button
                            variant="outline"
                            className="h-11 @3xl:h-9"
                            asChild
                        >
                            <Link href={show(settlement.id)}>
                                Revisar y cerrar
                            </Link>
                        </Button>
                    </li>
                ))}
            </ul>
        </div>
    );
}
