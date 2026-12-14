import { Head, Link } from '@inertiajs/react';
import { ChevronRight, ReceiptText } from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
import { ExpenseReportStatusBadge } from '@/components/expense-reports/expense-report-status-badge';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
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

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Comprobaciones"
                    description="Los gastos que se comprobaron en cada viaje y en qué etapa va su revisión."
                />

                {data.length === 0 ? (
                    <EmptyState
                        icon={ReceiptText}
                        title="Todavía no hay comprobaciones"
                        description="Abre una requisición para consultar o capturar sus gastos."
                    >
                        <Button asChild variant="outline">
                            <Link href={requisitionsIndex()}>
                                Ir a Requisiciones
                            </Link>
                        </Button>
                    </EmptyState>
                ) : (
                    <ul
                        aria-label="Comprobaciones de gastos"
                        className="divide-y overflow-hidden rounded-xl border bg-card shadow-xs"
                    >
                        {data.map((report) => (
                            <li key={report.id}>
                                <Link
                                    href={show(report.id)}
                                    className="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3.5 text-sm transition-colors outline-none hover:bg-muted/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset md:px-5"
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

                <Pagination
                    label="Páginas de comprobaciones"
                    previous={previous}
                    next={next}
                />
            </div>
        </>
    );
}

ExpenseReportsIndex.layout = {
    breadcrumbs: [{ title: 'Comprobaciones', href: index() }],
};
