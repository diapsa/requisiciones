import { FileCode2, FileText, Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import { destroy } from '@/actions/App/Http/Controllers/ExpenseReports/ExpenseController';
import { show as file } from '@/actions/App/Http/Controllers/ExpenseReports/ExpenseFileController';
import { DeleteCatalogItemDialog } from '@/components/delete-catalog-item-dialog';
import { ExpenseDialog } from '@/components/expense-reports/expense-dialog';
import { FileViewer } from '@/components/file-viewer';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { formatCurrency, formatDate } from '@/lib/catalogs';
import { cn } from '@/lib/utils';
import type { Expense, ExpenseFormOptions, ReceiptType } from '@/types';

const receiptTones: Record<ReceiptType, string> = {
    cfdi_invoice:
        'bg-emerald-500/10 text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-300',
    non_fiscal_receipt:
        'bg-amber-500/10 text-amber-700 dark:bg-amber-400/15 dark:text-amber-300',
    no_receipt:
        'bg-red-500/10 text-red-700 dark:bg-red-400/15 dark:text-red-300',
};

const fileLinkClassName =
    'inline-flex min-h-6 items-center gap-1 text-xs font-medium text-brand-navy underline-offset-4 hover:underline dark:text-brand-orange';

/**
 * The invoices and tickets of a report with its total. In a draft, the requester adds, changes and removes them here.
 */
export function ExpensesCard({
    expenseReportId,
    expenses,
    total,
    expenseForm,
}: {
    expenseReportId: number;
    expenses: Expense[];
    total: string;
    expenseForm: ExpenseFormOptions | null;
}) {
    const [isDialogOpen, setIsDialogOpen] = useState(false);
    const [editingExpenseId, setEditingExpenseId] = useState<number | null>(
        null,
    );
    const editingExpense = expenses.find(
        (expense) => expense.id === editingExpenseId,
    );

    function openDialog(expenseId: number | null) {
        setEditingExpenseId(expenseId);
        setIsDialogOpen(true);
    }

    return (
        <Card>
            <CardHeader className="flex-row flex-wrap items-center justify-between gap-3">
                <h2 className="font-semibold">Gastos</h2>
                {expenseForm && expenses.length > 0 && (
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => openDialog(null)}
                        aria-haspopup="dialog"
                    >
                        <Plus />
                        Agregar gasto
                    </Button>
                )}
            </CardHeader>
            <CardContent>
                {expenses.length === 0 ? (
                    <div className="flex flex-col items-center gap-3 rounded-lg border border-dashed px-4 py-8 text-center text-sm text-muted-foreground">
                        <p>Todavía no hay gastos.</p>
                        {expenseForm && (
                            <>
                                <p className="max-w-md">
                                    Agrega cada factura o ticket del viaje. Con
                                    el XML de la factura llenamos los datos por
                                    ti.
                                </p>
                                <Button
                                    type="button"
                                    onClick={() => openDialog(null)}
                                    aria-haspopup="dialog"
                                >
                                    <Plus />
                                    Agregar gasto
                                </Button>
                            </>
                        )}
                    </div>
                ) : (
                    <div className="@container">
                        <ul aria-label="Gastos" className="divide-y border-y">
                            {expenses.map((expense) => (
                                <li
                                    key={expense.id}
                                    className="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-2 py-3.5 text-sm @2xl:flex"
                                >
                                    <div className="col-start-1 row-start-1 grid min-w-0 flex-1 gap-0.5 self-start @2xl:self-center">
                                        <p className="font-medium wrap-anywhere">
                                            {expense.vendor_name}
                                        </p>
                                        <p className="text-xs wrap-anywhere text-muted-foreground">
                                            <span className="whitespace-nowrap">
                                                {formatDate(
                                                    expense.incurred_on,
                                                )}
                                            </span>
                                            {' · '}
                                            {expenseDetail(expense)}
                                        </p>
                                    </div>
                                    <p className="col-start-2 row-start-1 self-start text-right text-base font-semibold whitespace-nowrap tabular-nums @2xl:order-2 @2xl:w-28 @2xl:self-center @2xl:text-sm">
                                        {formatCurrency(expense.total_amount)}
                                    </p>
                                    <div className="col-start-1 row-start-2 flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1 @2xl:order-1 @2xl:w-56 @2xl:shrink-0">
                                        <Badge
                                            variant="outline"
                                            className={cn(
                                                'border-transparent',
                                                receiptTones[
                                                    expense.receipt_type
                                                ],
                                            )}
                                        >
                                            {expense.receipt_type_label}
                                        </Badge>
                                        {expense.has_receipt && (
                                            <FileViewer
                                                url={file.url({
                                                    expenseReport:
                                                        expenseReportId,
                                                    expense: expense.id,
                                                    file: 'receipt',
                                                })}
                                                title={`${expense.vendor_name} · ${formatCurrency(expense.total_amount)}`}
                                            >
                                                <button
                                                    type="button"
                                                    aria-label={`Ver comprobante de ${expense.vendor_name}`}
                                                    className={
                                                        fileLinkClassName
                                                    }
                                                >
                                                    <FileText className="size-3.5" />
                                                    Ver
                                                </button>
                                            </FileViewer>
                                        )}
                                        {expense.has_xml && (
                                            <a
                                                href={file.url({
                                                    expenseReport:
                                                        expenseReportId,
                                                    expense: expense.id,
                                                    file: 'xml',
                                                })}
                                                target="_blank"
                                                rel="noreferrer"
                                                aria-label={`XML de ${expense.vendor_name}`}
                                                className={fileLinkClassName}
                                            >
                                                <FileCode2 className="size-3.5" />
                                                XML
                                            </a>
                                        )}
                                    </div>
                                    {expenseForm && (
                                        <div className="col-start-2 row-start-2 -mr-2 flex justify-end gap-1 @2xl:order-3">
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                onClick={() =>
                                                    openDialog(expense.id)
                                                }
                                                aria-haspopup="dialog"
                                            >
                                                <Pencil />
                                                <span className="sr-only">
                                                    Editar {expense.vendor_name}
                                                </span>
                                            </Button>
                                            <DeleteCatalogItemDialog
                                                itemName={expense.vendor_name}
                                                description="El gasto y sus archivos se quitarán de la comprobación."
                                                form={destroy.form({
                                                    expenseReport:
                                                        expenseReportId,
                                                    expense: expense.id,
                                                })}
                                            />
                                        </div>
                                    )}
                                </li>
                            ))}
                        </ul>
                        <div className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 pt-4">
                            <p className="text-sm text-muted-foreground">
                                Total de esta comprobación
                            </p>
                            <p className="text-2xl font-semibold tracking-tight tabular-nums">
                                {formatCurrency(total)}
                            </p>
                        </div>
                    </div>
                )}
            </CardContent>

            {expenseForm && (
                <ExpenseDialog
                    open={isDialogOpen}
                    onOpenChange={setIsDialogOpen}
                    expenseReportId={expenseReportId}
                    options={expenseForm}
                    expense={editingExpense}
                />
            )}
        </Card>
    );
}

/**
 * The expense type and, for an invoice, its folio and issuer; otherwise the justification.
 */
function expenseDetail(expense: Expense): string {
    const invoice =
        expense.receipt_type === 'cfdi_invoice'
            ? [
                  expense.invoice_number && `Factura ${expense.invoice_number}`,
                  expense.issuer_rfc && `RFC ${expense.issuer_rfc}`,
              ]
            : [expense.justification];

    return [expense.expense_type, ...invoice].filter(Boolean).join(' · ');
}
