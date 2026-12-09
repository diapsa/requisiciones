import { Form, Link } from '@inertiajs/react';
import { ChevronRight, ReceiptText } from 'lucide-react';
import { store } from '@/actions/App/Http/Controllers/ExpenseReports/RequisitionExpenseReportController';
import { ExpenseReportStatusBadge } from '@/components/expense-reports/expense-report-status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { formatCurrency } from '@/lib/catalogs';
import { show } from '@/routes/expense-reports';
import type { ExpenseReportSummary } from '@/types';

/**
 * The expense reports of an authorized requisition. The requester opens a new one here; there can be several
 * partial reports, but only one draft at a time.
 */
export function RequisitionExpenseReportsCard({
    requisitionId,
    expenseReports,
    canCreate,
}: {
    requisitionId: number;
    expenseReports: ExpenseReportSummary[];
    canCreate: boolean;
}) {
    const openButton = canCreate && (
        <Form {...store.form(requisitionId)}>
            {({ processing }) => (
                <Button
                    type="submit"
                    variant={
                        expenseReports.length === 0 ? 'default' : 'outline'
                    }
                    size={expenseReports.length === 0 ? 'default' : 'sm'}
                    disabled={processing}
                >
                    <ReceiptText />
                    Comprobar gastos
                </Button>
            )}
        </Form>
    );

    return (
        <Card>
            <CardHeader className="flex-row flex-wrap items-center justify-between gap-3">
                <h2 className="font-semibold">Comprobaciones</h2>
                {expenseReports.length > 0 && openButton}
            </CardHeader>
            <CardContent>
                {expenseReports.length === 0 ? (
                    <div className="flex flex-col items-center gap-3 rounded-lg border border-dashed px-4 py-6 text-center text-sm text-muted-foreground">
                        <p className="max-w-md">
                            {canCreate
                                ? 'Al regresar del viaje, comprueba aquí tus gastos con sus facturas y tickets.'
                                : 'Todavía no hay comprobaciones.'}
                        </p>
                        {openButton}
                    </div>
                ) : (
                    <ul
                        aria-label="Comprobaciones"
                        className="divide-y rounded-lg border"
                    >
                        {expenseReports.map((expenseReport) => (
                            <li key={expenseReport.id}>
                                <Link
                                    href={show(expenseReport.id)}
                                    className="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3 text-sm transition-colors hover:bg-muted/50"
                                >
                                    <span className="font-medium">
                                        Comprobación {expenseReport.sequence}
                                    </span>
                                    <ExpenseReportStatusBadge
                                        status={expenseReport.status}
                                        label={expenseReport.status_label}
                                    />
                                    <span className="ml-auto font-semibold tabular-nums">
                                        {formatCurrency(expenseReport.total)}
                                    </span>
                                    <ChevronRight className="size-4 text-muted-foreground" />
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
