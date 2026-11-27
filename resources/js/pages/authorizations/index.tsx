import { Head, Link } from '@inertiajs/react';
import { CircleCheck } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { formatCurrency, formatDate } from '@/lib/catalogs';
import { index } from '@/routes/authorizations';
import { show as showExpenseReport } from '@/routes/expense-reports';
import { show } from '@/routes/requisitions';
import type { AuthorizationListItem, ExpenseReportReviewItem } from '@/types';

const submittedAtFormatter = new Intl.DateTimeFormat('es-MX', {
    dateStyle: 'medium',
});

/**
 * Requisitions and expense reports awaiting the signed-in user's decision.
 */
export default function AuthorizationsIndex({
    requisitions,
    expenseReports,
}: {
    requisitions: AuthorizationListItem[];
    expenseReports: ExpenseReportReviewItem[];
}) {
    return (
        <>
            <Head title="Autorizaciones" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <header className="border-l-4 border-brand-orange pl-3">
                    <h2 className="text-xl font-semibold tracking-tight">
                        Autorizaciones
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        Requisiciones y comprobaciones que esperan tu decisión.
                    </p>
                </header>

                <section className="grid gap-3">
                    <h3 className="font-semibold">
                        Requisiciones por autorizar
                    </h3>
                    {requisitions.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 rounded-xl border border-dashed border-sidebar-border/70 px-4 py-12 text-center dark:border-sidebar-border">
                            <CircleCheck className="size-8 text-emerald-600 dark:text-emerald-400" />
                            <p className="font-medium">
                                No tienes requisiciones pendientes.
                            </p>
                        </div>
                    ) : (
                        <div className="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                            <table
                                aria-label="Requisiciones por autorizar"
                                className="w-full text-sm"
                            >
                                <thead className="bg-muted/50 text-left text-xs tracking-wide text-muted-foreground uppercase">
                                    <tr>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-medium"
                                        >
                                            Folio
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-medium"
                                        >
                                            Solicitante
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-medium"
                                        >
                                            Servicio
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-medium"
                                        >
                                            Enviada
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-medium"
                                        >
                                            Etapa
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 text-right font-medium"
                                        >
                                            Total
                                        </th>
                                        <th
                                            scope="col"
                                            className="w-px px-4 py-3"
                                        >
                                            <span className="sr-only">
                                                Acciones
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-sidebar-border/70 dark:divide-sidebar-border">
                                    {requisitions.map((requisition) => (
                                        <tr
                                            key={requisition.id}
                                            className="hover:bg-muted/40"
                                        >
                                            <td className="px-4 py-3 font-mono font-medium wrap-anywhere">
                                                {requisition.number}
                                            </td>
                                            <td className="px-4 py-3 whitespace-nowrap">
                                                {requisition.requester ?? '—'}
                                            </td>
                                            <td className="max-w-md px-4 py-3">
                                                <div className="truncate">
                                                    {
                                                        requisition.service_description
                                                    }
                                                </div>
                                                <div className="truncate text-xs text-muted-foreground">
                                                    {formatDate(
                                                        requisition.starts_on,
                                                    )}{' '}
                                                    –{' '}
                                                    {formatDate(
                                                        requisition.ends_on,
                                                    )}
                                                    {requisition.project &&
                                                        ` · ${requisition.project.name}`}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 whitespace-nowrap">
                                                {requisition.submitted_at
                                                    ? submittedAtFormatter.format(
                                                          new Date(
                                                              requisition.submitted_at,
                                                          ),
                                                      )
                                                    : '—'}
                                            </td>
                                            <td className="px-4 py-3 whitespace-nowrap">
                                                {requisition.stage ?? '—'}
                                            </td>
                                            <td className="px-4 py-3 text-right whitespace-nowrap tabular-nums">
                                                {formatCurrency(
                                                    requisition.total,
                                                )}
                                            </td>
                                            <td className="px-4 py-2">
                                                <Button size="sm" asChild>
                                                    <Link
                                                        href={show(requisition)}
                                                    >
                                                        Revisar
                                                    </Link>
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>

                <section className="grid gap-3">
                    <h3 className="font-semibold">
                        Comprobaciones por revisar
                    </h3>
                    {expenseReports.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No tienes comprobaciones pendientes.
                        </p>
                    ) : (
                        <ul className="divide-y rounded-xl border">
                            {expenseReports.map((report) => (
                                <li
                                    key={report.id}
                                    className="flex flex-wrap items-center justify-between gap-3 p-4"
                                >
                                    <div className="grid gap-1 text-sm">
                                        <p className="font-medium">
                                            {report.requisition
                                                ? report.requisition + ' · '
                                                : ''}
                                            Comprobación {report.sequence}
                                        </p>
                                        <p className="text-muted-foreground">
                                            {[report.requester, report.stage]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </p>
                                    </div>
                                    <Button size="sm" asChild>
                                        <Link
                                            href={showExpenseReport(report.id)}
                                        >
                                            Revisar
                                        </Link>
                                    </Button>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}

AuthorizationsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Autorizaciones',
            href: index(),
        },
    ],
};
