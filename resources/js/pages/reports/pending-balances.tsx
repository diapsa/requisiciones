import { Head, Link } from '@inertiajs/react';
import { CircleCheck } from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
import { NonDeductibleBadge } from '@/components/requisitions/non-deductible-badge';
import { PageHeader } from '@/components/page-header';
import {
    ExcelDownloadButton,
    Money,
    ReportSummary,
    ReportTabs,
} from '@/components/reports/report-parts';
import { Badge } from '@/components/ui/badge';
import { formatCurrency, formatDate } from '@/lib/catalogs';
import { show } from '@/routes/requisitions';
import { index as reportsIndex } from '@/routes/reports';
import { exportMethod as exportExcel } from '@/routes/reports/pending-balances';
import type {
    PendingBalance,
    PendingBalanceSituation,
    PendingBalancesSummary,
} from '@/types';

const situations: Record<
    PendingBalanceSituation,
    { label: string; className: string }
> = {
    not_reported: {
        label: 'Sin comprobar',
        className:
            'bg-amber-500/10 text-amber-700 dark:bg-amber-400/15 dark:text-amber-300',
    },
    in_review: {
        label: 'En revisión',
        className:
            'bg-sky-500/10 text-sky-700 dark:bg-sky-400/15 dark:text-sky-300',
    },
    ready: {
        label: 'Lista para cerrar',
        className:
            'bg-emerald-500/10 text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-300',
    },
};

/**
 * The money employees received and have not settled yet, as of today.
 */
export default function PendingBalancesReport({
    requisitions,
    summary,
}: {
    requisitions: PendingBalance[];
    summary: PendingBalancesSummary;
}) {
    return (
        <>
            <Head title="Saldos pendientes" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Reportes"
                    description="Cuánto ha costado atender a cada cliente y quién tiene dinero por comprobar."
                >
                    <ExcelDownloadButton href={exportExcel.url()} />
                </PageHeader>
                <ReportTabs />

                <ReportSummary
                    cards={[
                        {
                            label: 'Por comprobar',
                            value: formatCurrency(summary.unreported),
                            description:
                                'Anticipos depositados que todavía no se comprueban o están en revisión.',
                        },
                        {
                            label: 'Vencidas',
                            value: String(summary.overdue),
                            description:
                                'Sin comprobar y ya pasó el fin de mes del viaje.',
                            isWarning: summary.overdue > 0,
                        },
                        {
                            label: 'Listas para cerrar',
                            value: String(summary.ready),
                            description:
                                'Con la comprobación aprobada; falta liquidar el saldo.',
                        },
                    ]}
                />

                {requisitions.length === 0 ? (
                    <EmptyState
                        icon={CircleCheck}
                        tone="done"
                        title="Nadie tiene saldos pendientes"
                    />
                ) : (
                    <div className="overflow-x-auto rounded-xl border bg-card">
                        <table
                            aria-label="Saldos pendientes"
                            className="w-full text-sm"
                        >
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 font-medium"
                                    >
                                        Requisición
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 font-medium"
                                    >
                                        Regreso
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 font-medium"
                                    >
                                        Situación
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 text-right font-medium"
                                    >
                                        Depositado
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 text-right font-medium"
                                    >
                                        Comprobado
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 text-right font-medium"
                                    >
                                        Saldo
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {requisitions.map((requisition) => (
                                    <BalanceRow
                                        key={requisition.id}
                                        requisition={requisition}
                                    />
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </>
    );
}

function BalanceRow({ requisition }: { requisition: PendingBalance }) {
    const situation = situations[requisition.situation];

    return (
        <tr>
            <td className="px-4 py-3">
                <div className="flex min-w-0 items-center gap-1.5">
                    <Link
                        href={show(requisition.id)}
                        className="font-mono font-medium underline-offset-4 hover:underline"
                    >
                        {requisition.number}
                    </Link>
                    {requisition.is_deductible === false && (
                        <NonDeductibleBadge className="shrink-0" />
                    )}
                </div>
                <div className="font-medium">{requisition.requester}</div>
                {requisition.project && (
                    <div className="text-muted-foreground">
                        {requisition.project}
                    </div>
                )}
            </td>
            <td className="px-4 py-3 whitespace-nowrap">
                {formatDate(requisition.ends_on)}
                <div className="text-xs text-muted-foreground">
                    Comprobar a más tardar el {formatDate(requisition.due_on)}
                </div>
            </td>
            <td className="px-4 py-3">
                <div className="flex flex-wrap gap-1.5">
                    <Badge
                        variant="outline"
                        className={`border-transparent ${situation.className}`}
                    >
                        {situation.label}
                    </Badge>
                    {requisition.is_overdue && (
                        <Badge
                            variant="outline"
                            className="border-transparent bg-red-500/10 text-red-700 dark:bg-red-400/15 dark:text-red-300"
                        >
                            Vencida
                        </Badge>
                    )}
                </div>
            </td>
            <td className="px-4 py-3 text-right whitespace-nowrap">
                <Money amount={requisition.deposited} />
            </td>
            <td className="px-4 py-3 text-right whitespace-nowrap">
                <Money amount={requisition.spent} />
            </td>
            <td className="px-4 py-3 text-right font-semibold whitespace-nowrap">
                <Money amount={requisition.pending_balance} />
            </td>
        </tr>
    );
}

PendingBalancesReport.layout = {
    breadcrumbs: [{ title: 'Reportes', href: reportsIndex() }],
};
