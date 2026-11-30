import { Head } from '@inertiajs/react';
import { CircleCheck } from 'lucide-react';
import { BalanceSummary } from '@/components/balances/balance-summary';
import { PendingDepositsTable } from '@/components/balances/pending-deposits-table';
import { PendingSettlementsTable } from '@/components/balances/pending-settlements-table';
import { index } from '@/routes/balances';
import type {
    BalanceSummary as BalanceSummaryTotals,
    PendingDeposit,
    PendingSettlement,
} from '@/types';

function EmptyState({ message }: { message: string }) {
    return (
        <div className="flex flex-col items-center gap-2 rounded-xl border border-dashed border-sidebar-border/70 px-4 py-12 text-center dark:border-sidebar-border">
            <CircleCheck className="size-8 text-emerald-600 dark:text-emerald-400" />
            <p className="font-medium">{message}</p>
        </div>
    );
}

/**
 * Advances the manager still has to deposit and balances ready to settle.
 */
export default function BalancesIndex({
    pendingDeposits,
    pendingSettlements,
    summary,
}: {
    pendingDeposits: PendingDeposit[];
    pendingSettlements: PendingSettlement[];
    summary: BalanceSummaryTotals;
}) {
    return (
        <>
            <Head title="Depósitos y saldos" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <header className="border-l-4 border-brand-orange pl-3">
                    <h2 className="text-xl font-semibold tracking-tight">
                        Depósitos y saldos
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        Anticipos por depositar y saldos por liquidar.
                    </p>
                </header>

                <BalanceSummary summary={summary} />

                <section className="grid gap-3">
                    <h3 className="font-semibold">Anticipos por depositar</h3>
                    {pendingDeposits.length === 0 ? (
                        <EmptyState message="No hay anticipos pendientes de depósito." />
                    ) : (
                        <PendingDepositsTable deposits={pendingDeposits} />
                    )}
                </section>

                <section className="grid gap-3">
                    <h3 className="font-semibold">Saldos por liquidar</h3>
                    {pendingSettlements.length === 0 ? (
                        <EmptyState message="No hay saldos pendientes de liquidar." />
                    ) : (
                        <PendingSettlementsTable
                            settlements={pendingSettlements}
                        />
                    )}
                </section>
            </div>
        </>
    );
}

BalancesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Depósitos y saldos',
            href: index(),
        },
    ],
};
