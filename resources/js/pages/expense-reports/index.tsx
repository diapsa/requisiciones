import { Head, Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { ExpenseReportStatusBadge } from '@/components/expense-reports/expense-report-status-badge';
import { Button } from '@/components/ui/button';
import { formatCurrency } from '@/lib/catalogs';
import { index, show } from '@/routes/expense-reports';
import { index as requisitionsIndex } from '@/routes/requisitions';
import type { ExpenseReportSummary } from '@/types';

type ExpenseReportListItem = Omit<ExpenseReportSummary, 'submitted_at'> & {
    requisition_number: string | null;
    requester: string | null;
};

export default function ExpenseReportsIndex({
    expenseReports,
}: {
    expenseReports: {
        data: ExpenseReportListItem[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
}) {
    const {
        data,
        prev_page_url: previous,
        next_page_url: next,
    } = expenseReports;

    return (
        <>
            <Head title="Comprobaciones" />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <header className="border-l-4 border-brand-orange pl-3">
                    <h2 className="text-xl font-semibold tracking-tight">
                        Comprobaciones
                    </h2>
                </header>

                {data.length === 0 ? (
                    <div className="flex flex-col items-center gap-3 rounded-lg border border-dashed px-4 py-10 text-center">
                        <p className="text-sm text-muted-foreground">
                            Todavía no hay comprobaciones en esta página. Abre
                            una requisición para consultar o capturar sus
                            gastos.
                        </p>
                        <Button asChild variant="outline">
                            <Link href={requisitionsIndex()}>
                                Ir a Requisiciones
                            </Link>
                        </Button>
                    </div>
                ) : (
                    <ul
                        aria-label="Comprobaciones de gastos"
                        className="divide-y rounded-lg border"
                    >
                        {data.map((report) => (
                            <li key={report.id}>
                                <Link
                                    href={show(report.id)}
                                    className="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3 text-sm transition-colors hover:bg-muted/50"
                                >
                                    <span className="flex-1 basis-40">
                                        <span className="block font-medium">
                                            {report.requisition_number &&
                                                `${report.requisition_number} · `}
                                            Comprobación {report.sequence}
                                        </span>
                                        {report.requester && (
                                            <span className="block text-muted-foreground">
                                                {report.requester}
                                            </span>
                                        )}
                                    </span>
                                    <ExpenseReportStatusBadge
                                        status={report.status}
                                        label={report.status_label}
                                    />
                                    <span className="font-semibold tabular-nums">
                                        {formatCurrency(report.total)}
                                    </span>
                                    <ChevronRight
                                        className="size-4 text-muted-foreground"
                                        aria-hidden="true"
                                    />
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}

                {(previous || next) && (
                    <nav
                        aria-label="Páginas de comprobaciones"
                        className="flex justify-end gap-2"
                    >
                        {previous && (
                            <Button asChild variant="outline">
                                <Link href={previous}>Anterior</Link>
                            </Button>
                        )}
                        {next && (
                            <Button asChild variant="outline">
                                <Link href={next}>Siguiente</Link>
                            </Button>
                        )}
                    </nav>
                )}
            </div>
        </>
    );
}

ExpenseReportsIndex.layout = {
    breadcrumbs: [{ title: 'Comprobaciones', href: index() }],
};
