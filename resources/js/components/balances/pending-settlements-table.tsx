import { Link } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatCurrency } from '@/lib/catalogs';
import { show } from '@/routes/requisitions';
import type { PendingSettlement } from '@/types';

/**
 * Who owes whom, in words: a positive balance comes back from the employee, a negative one DIAPSA pays out.
 */
function SettlementBadge({ balance }: { balance: string }) {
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
export function PendingSettlementsTable({
    settlements,
}: {
    settlements: PendingSettlement[];
}) {
    return (
        <div className="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table aria-label="Saldos por liquidar" className="w-full text-sm">
                <thead className="bg-muted/50 text-left text-xs tracking-wide text-muted-foreground uppercase">
                    <tr>
                        <th scope="col" className="px-4 py-3 font-medium">
                            Folio
                        </th>
                        <th scope="col" className="px-4 py-3 font-medium">
                            Solicitante
                        </th>
                        <th
                            scope="col"
                            className="px-4 py-3 text-right font-medium"
                        >
                            Anticipos
                        </th>
                        <th
                            scope="col"
                            className="px-4 py-3 text-right font-medium"
                        >
                            Gastos aprobados
                        </th>
                        <th scope="col" className="px-4 py-3 font-medium">
                            Saldo
                        </th>
                        <th scope="col" className="w-px px-4 py-3">
                            <span className="sr-only">Acciones</span>
                        </th>
                    </tr>
                </thead>
                <tbody className="divide-y divide-sidebar-border/70 dark:divide-sidebar-border">
                    {settlements.map((settlement) => (
                        <tr key={settlement.id} className="hover:bg-muted/40">
                            <td className="px-4 py-3 font-mono font-medium whitespace-nowrap">
                                {settlement.number}
                            </td>
                            <td className="px-4 py-3">
                                <div className="whitespace-nowrap">
                                    {settlement.requester ?? '—'}
                                </div>
                                {settlement.project && (
                                    <div className="text-xs whitespace-nowrap text-muted-foreground">
                                        {settlement.project.name}
                                    </div>
                                )}
                            </td>
                            <td className="px-4 py-3 text-right whitespace-nowrap tabular-nums">
                                {formatCurrency(settlement.advances)}
                            </td>
                            <td className="px-4 py-3 text-right whitespace-nowrap tabular-nums">
                                {formatCurrency(settlement.approved_expenses)}
                            </td>
                            <td className="px-4 py-3 whitespace-nowrap">
                                <SettlementBadge
                                    balance={settlement.pending_balance}
                                />
                            </td>
                            <td className="px-4 py-2">
                                <Button size="sm" asChild>
                                    <Link href={show(settlement.id)}>
                                        Revisar y cerrar
                                    </Link>
                                </Button>
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
