import { Form, Head, setLayoutProps } from '@inertiajs/react';
import { Send, TriangleAlert } from 'lucide-react';
import { useState } from 'react';
import { NonDeductibleBadge } from '@/components/requisitions/non-deductible-badge';
import { destroy } from '@/actions/App/Http/Controllers/ExpenseReports/ExpenseReportController';
import { store as submit } from '@/actions/App/Http/Controllers/ExpenseReports/ExpenseReportSubmissionController';
import { store as decide } from '@/actions/App/Http/Controllers/ExpenseReports/ExpenseReportDecisionController';
import { store as requestPdf } from '@/actions/App/Http/Controllers/ExpenseReports/ExpenseReportPdfController';
import { DecisionBar } from '@/components/authorizations/decision-bar';
import { DeleteCatalogItemDialog } from '@/components/delete-catalog-item-dialog';
import { DocumentPdfButton } from '@/components/document-pdf-button';
import { BudgetCard } from '@/components/expense-reports/budget-card';
import { ExpenseReportStatusBadge } from '@/components/expense-reports/expense-report-status-badge';
import { ExpensesCard } from '@/components/expense-reports/expenses-card';
import { RequisitionApprovalsCard } from '@/components/requisitions/requisition-approvals-card';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { formatCurrency, formatDateRange } from '@/lib/catalogs';
import { show as showExpenseReport } from '@/routes/expense-reports';
import { index, show as showRequisition } from '@/routes/requisitions';
import type {
    BudgetComparison,
    Expense,
    ExpenseFormOptions,
    ExpenseReportSummary,
    PendingExpenseReportApproval,
    RequisitionApproval,
} from '@/types';

export default function ExpenseReportsShow({
    expenseReport,
    requisition,
    expenses,
    budget,
    pendingApproval,
    approvals,
    can,
    expenseForm,
}: {
    expenseReport: ExpenseReportSummary;
    requisition: {
        id: number;
        number: string;
        is_deductible: boolean;
        requester: string | null;
        starts_on: string;
        ends_on: string;
    };
    expenses: Expense[];
    budget: BudgetComparison;
    pendingApproval: PendingExpenseReportApproval | null;
    approvals: RequisitionApproval[];
    can: { update: boolean; delete: boolean; decide: boolean };
    expenseForm: ExpenseFormOptions | null;
}) {
    const title = `Comprobación ${expenseReport.sequence}`;

    setLayoutProps({
        breadcrumbs: [
            { title: 'Requisiciones', href: index() },
            {
                title: requisition.number,
                href: showRequisition(requisition.id),
            },
            { title, href: showExpenseReport(expenseReport.id) },
        ],
    });

    return (
        <>
            <Head title={`${title} · ${requisition.number}`} />

            <div className="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-wrap items-start justify-between gap-4">
                    <div className="grid min-w-0 gap-1.5">
                        <div className="flex flex-wrap items-center gap-3">
                            <h1 className="text-2xl font-semibold tracking-tight">
                                {title}
                            </h1>
                            <ExpenseReportStatusBadge
                                status={expenseReport.status}
                                label={expenseReport.status_label}
                            />
                        </div>
                        <p className="text-sm text-muted-foreground">
                            <span className="font-mono">
                                {requisition.number}
                            </span>{' '}
                            {requisition.is_deductible === false && (
                                <NonDeductibleBadge className="align-middle" />
                            )}{' '}
                            · viaje{' '}
                            {formatDateRange(
                                requisition.starts_on,
                                requisition.ends_on,
                            )}
                            {requisition.requester &&
                                ` · ${requisition.requester}`}
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <DocumentPdfButton
                            request={requestPdf(expenseReport.id)}
                        />
                        {can.update && (
                            <SubmitExpenseReportDialog
                                expenseReportId={expenseReport.id}
                                title={title}
                                total={expenseReport.total}
                                expensesCount={expenses.length}
                            />
                        )}
                        {can.delete && (
                            <DeleteCatalogItemDialog
                                itemName={title}
                                description="La comprobación se eliminará con sus gastos y archivos."
                                form={destroy.form(expenseReport.id)}
                            />
                        )}
                    </div>
                </header>

                <ExpensesCard
                    expenseReportId={expenseReport.id}
                    expenses={expenses}
                    total={expenseReport.total}
                    expenseForm={expenseForm}
                />

                <BudgetCard budget={budget} />

                {(approvals.length > 0 || pendingApproval) && (
                    <RequisitionApprovalsCard
                        approvals={approvals}
                        pendingStage={pendingApproval?.label ?? null}
                    />
                )}

                {can.decide && pendingApproval && (
                    <DecisionBar
                        key={pendingApproval.value}
                        form={decide.form(expenseReport.id)}
                        subject={`la ${title.toLowerCase()}`}
                        total={expenseReport.total}
                        stage={pendingApproval.label}
                        options={['rejected', 'approved']}
                        data={{ stage: pendingApproval.value }}
                    />
                )}
            </div>
        </>
    );
}

/**
 * Send the report to review after checking how many expenses and how much it carries.
 */
function SubmitExpenseReportDialog({
    expenseReportId,
    title,
    total,
    expensesCount,
}: {
    expenseReportId: number;
    title: string;
    total: string;
    expensesCount: number;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button type="button">
                    <Send />
                    Enviar a revisión
                </Button>
            </DialogTrigger>

            <DialogContent className="gap-0 overflow-hidden p-0 sm:max-w-lg">
                <DialogHeader className="flex-row items-center gap-4 border-b px-6 py-5 text-left">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-orange/15 text-brand-navy dark:text-brand-orange">
                        <Send className="size-5" />
                    </span>
                    <div className="grid gap-1">
                        <DialogTitle>Enviar {title}</DialogTitle>
                        <DialogDescription>
                            {expensesCount === 1
                                ? '1 gasto'
                                : `${expensesCount} gastos`}{' '}
                            por {formatCurrency(total)}. Después ya no podrás
                            cambiarla.
                        </DialogDescription>
                    </div>
                </DialogHeader>

                <Form
                    {...submit.form(expenseReportId)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-3 px-6 py-5 text-sm">
                                {errors.expenseReport && (
                                    <p className="flex gap-2 rounded-lg border border-destructive/40 bg-destructive/10 px-3 py-2 text-destructive-foreground">
                                        <TriangleAlert className="mt-0.5 size-4 shrink-0" />
                                        {errors.expenseReport}
                                    </p>
                                )}
                                <p className="text-muted-foreground">
                                    Revisa que cada gasto tenga su comprobante y
                                    que los tickets o gastos sin comprobante
                                    estén justificados.
                                </p>
                            </div>
                            <div className="flex justify-end gap-2 border-t bg-muted/40 px-6 py-4">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={() => setOpen(false)}
                                    disabled={processing}
                                >
                                    Cancelar
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Enviar a revisión
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
