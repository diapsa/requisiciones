import { FileCode2, FileText, Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import { destroy } from '@/actions/App/Http/Controllers/ExpenseReports/ExpenseController';
import { show as file } from '@/actions/App/Http/Controllers/ExpenseReports/ExpenseFileController';
import { DeleteCatalogItemDialog } from '@/components/delete-catalog-item-dialog';
import { ExpenseDialog } from '@/components/expense-reports/expense-dialog';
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
                <h3 className="font-semibold">Gastos</h3>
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
                    <div className="overflow-x-auto">
                        <table aria-label="Gastos" className="w-full text-sm">
                            <thead className="text-left text-xs tracking-wide text-muted-foreground uppercase">
                                <tr>
                                    <th
                                        scope="col"
                                        className="py-2 pr-4 font-medium"
                                    >
                                        Fecha
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-2 font-medium"
                                    >
                                        Concepto
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-2 font-medium"
                                    >
                                        Comprobante
                                    </th>
                                    <th
                                        scope="col"
                                        className="py-2 pl-4 text-right font-medium"
                                    >
                                        Total
                                    </th>
                                    {expenseForm && (
                                        <th
                                            scope="col"
                                            className="w-px py-2 pl-2"
                                        >
                                            <span className="sr-only">
                                                Acciones
                                            </span>
                                        </th>
                                    )}
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {expenses.map((expense) => (
                                    <tr key={expense.id} className="align-top">
                                        <td className="py-3 pr-4 whitespace-nowrap">
                                            {formatDate(expense.incurred_on)}
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="font-medium wrap-anywhere">
                                                {expense.vendor_name}
                                            </div>
                                            <div className="text-xs wrap-anywhere text-muted-foreground">
                                                {expenseDetail(expense)}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex flex-wrap items-center gap-2">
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
                                                    <FileLink
                                                        href={
                                                            file({
                                                                expenseReport:
                                                                    expenseReportId,
                                                                expense:
                                                                    expense.id,
                                                                file: 'receipt',
                                                            }).url
                                                        }
                                                        icon={FileText}
                                                        label="Ver"
                                                    />
                                                )}
                                                {expense.has_xml && (
                                                    <FileLink
                                                        href={
                                                            file({
                                                                expenseReport:
                                                                    expenseReportId,
                                                                expense:
                                                                    expense.id,
                                                                file: 'xml',
                                                            }).url
                                                        }
                                                        icon={FileCode2}
                                                        label="XML"
                                                    />
                                                )}
                                            </div>
                                        </td>
                                        <td className="py-3 pl-4 text-right font-medium whitespace-nowrap tabular-nums">
                                            {formatCurrency(
                                                expense.total_amount,
                                            )}
                                        </td>
                                        {expenseForm && (
                                            <td className="py-2 pl-2">
                                                <div className="flex justify-end gap-1">
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon"
                                                        onClick={() =>
                                                            openDialog(
                                                                expense.id,
                                                            )
                                                        }
                                                        aria-haspopup="dialog"
                                                    >
                                                        <Pencil />
                                                        <span className="sr-only">
                                                            Editar{' '}
                                                            {
                                                                expense.vendor_name
                                                            }
                                                        </span>
                                                    </Button>
                                                    <DeleteCatalogItemDialog
                                                        itemName={
                                                            expense.vendor_name
                                                        }
                                                        description="El gasto y sus archivos se quitarán de la comprobación."
                                                        form={destroy.form({
                                                            expenseReport:
                                                                expenseReportId,
                                                            expense: expense.id,
                                                        })}
                                                    />
                                                </div>
                                            </td>
                                        )}
                                    </tr>
                                ))}
                            </tbody>
                            <tfoot className="border-t">
                                <tr>
                                    <th
                                        scope="row"
                                        colSpan={3}
                                        className="py-3 pr-4 text-right font-medium"
                                    >
                                        Total de esta comprobación
                                    </th>
                                    <td className="py-3 pl-4 text-right text-base font-semibold whitespace-nowrap tabular-nums">
                                        {formatCurrency(total)}
                                    </td>
                                    {expenseForm && <td />}
                                </tr>
                            </tfoot>
                        </table>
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

function FileLink({
    href,
    icon: Icon,
    label,
}: {
    href: string;
    icon: typeof FileText;
    label: string;
}) {
    return (
        <a
            href={href}
            target="_blank"
            rel="noreferrer"
            className="inline-flex items-center gap-1 text-xs font-medium text-brand-navy underline-offset-4 hover:underline dark:text-brand-orange"
        >
            <Icon className="size-3.5" />
            {label}
        </a>
    );
}
