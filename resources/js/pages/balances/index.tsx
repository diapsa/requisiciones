import { Head } from '@inertiajs/react';
import { CircleCheck } from 'lucide-react';
import { BalanceSummary } from '@/components/balances/balance-summary';
import { PendingDepositsList } from '@/components/balances/pending-deposits-list';
import { PendingSettlementsList } from '@/components/balances/pending-settlements-list';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { SectionHeading } from '@/components/section-heading';
import { index } from '@/routes/balances';
import type {
    BalanceSummary as BalanceSummaryTotals,
    PendingDeposit,
    PendingSettlement,
} from '@/types';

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

            <div className="flex h-full flex-1 flex-col gap-8 p-4 md:p-6">
                <PageHeader
                    title="Depósitos y saldos"
                    description="Anticipos por depositar y saldos por liquidar."
                />

                <BalanceSummary summary={summary} />

                <section className="grid gap-3">
                    <SectionHeading
                        title="Anticipos por depositar"
                        count={pendingDeposits.length}
                    />
                    {pendingDeposits.length === 0 ? (
                        <EmptyState
                            icon={CircleCheck}
                            tone="done"
                            title="No hay anticipos pendientes de depósito"
                        />
                    ) : (
                        <PendingDepositsList deposits={pendingDeposits} />
                    )}
                </section>

                <section className="grid gap-3">
                    <SectionHeading
                        title="Saldos por liquidar"
                        count={pendingSettlements.length}
                    />
                    {pendingSettlements.length === 0 ? (
                        <EmptyState
                            icon={CircleCheck}
                            tone="done"
                            title="No hay saldos pendientes de liquidar"
                        />
                    ) : (
                        <PendingSettlementsList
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
