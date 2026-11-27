import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { formatCurrency } from '@/lib/catalogs';
import { cn } from '@/lib/utils';
import type { BudgetComparison } from '@/types';

/**
 * What was authorized against everything reported so far, by expense type, and what the balance means for the
 * requester (docs/reglas-de-negocio.md#saldo-y-cierre). Spending is compared by expense type because each one is
 * reported against its own budget.
 */
export function BudgetCard({ budget }: { budget: BudgetComparison }) {
    const balance = Number(budget.balance);

    return (
        <Card>
            <CardHeader>
                <h3 className="font-semibold">Autorizado contra comprobado</h3>
            </CardHeader>
            <CardContent className="grid gap-5">
                <div className="overflow-x-auto">
                    <table
                        aria-label="Autorizado contra comprobado por rubro"
                        className="w-full text-sm"
                    >
                        <thead className="text-left text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th
                                    scope="col"
                                    className="py-2 pr-4 font-medium"
                                >
                                    Rubro
                                </th>
                                <th
                                    scope="col"
                                    className="px-4 py-2 text-right font-medium"
                                >
                                    Autorizado
                                </th>
                                <th
                                    scope="col"
                                    className="px-4 py-2 text-right font-medium"
                                >
                                    Comprobado
                                </th>
                                <th
                                    scope="col"
                                    className="py-2 pl-4 text-right font-medium"
                                >
                                    Disponible
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {budget.rows.map((row) => {
                                const isOver = Number(row.available) < 0;

                                return (
                                    <tr key={row.expense_type_id}>
                                        <th
                                            scope="row"
                                            className="py-2.5 pr-4 text-left font-medium"
                                        >
                                            {row.expense_type}
                                        </th>
                                        <td className="px-4 py-2.5 text-right whitespace-nowrap tabular-nums">
                                            {formatCurrency(row.budgeted)}
                                        </td>
                                        <td className="px-4 py-2.5 text-right whitespace-nowrap tabular-nums">
                                            {formatCurrency(row.spent)}
                                        </td>
                                        <td
                                            className={cn(
                                                'py-2.5 pl-4 text-right font-medium whitespace-nowrap tabular-nums',
                                                isOver &&
                                                    'text-red-600 dark:text-red-400',
                                            )}
                                        >
                                            {isOver
                                                ? `Excedido ${formatCurrency(String(-Number(row.available)))}`
                                                : formatCurrency(row.available)}
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                        <tfoot className="border-t">
                            <tr className="font-semibold">
                                <th
                                    scope="row"
                                    className="py-2.5 pr-4 text-left"
                                >
                                    Total
                                </th>
                                <td className="px-4 py-2.5 text-right tabular-nums">
                                    {formatCurrency(budget.budgeted)}
                                </td>
                                <td className="px-4 py-2.5 text-right tabular-nums">
                                    {formatCurrency(budget.spent)}
                                </td>
                                <td />
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <dl className="grid gap-4 rounded-lg border bg-muted/30 p-4 text-sm sm:grid-cols-3">
                    <div className="grid gap-1">
                        <dt className="text-muted-foreground">
                            Anticipo recibido
                        </dt>
                        <dd className="text-lg font-semibold tabular-nums">
                            {formatCurrency(budget.deposited)}
                        </dd>
                    </div>
                    <div className="grid gap-1">
                        <dt className="text-muted-foreground">Comprobado</dt>
                        <dd className="text-lg font-semibold tabular-nums">
                            {formatCurrency(budget.spent)}
                        </dd>
                    </div>
                    <div className="grid gap-1">
                        <dt className="text-muted-foreground">Saldo</dt>
                        <dd
                            className={cn(
                                'text-lg font-semibold tabular-nums',
                                balance < 0 &&
                                    'text-emerald-700 dark:text-emerald-300',
                                balance > 0 &&
                                    'text-amber-700 dark:text-amber-300',
                            )}
                        >
                            {formatCurrency(String(Math.abs(balance)))}
                        </dd>
                        <p className="text-xs text-muted-foreground">
                            {balance > 0
                                ? 'Te sobra: se regresa a DIAPSA o se descuenta.'
                                : balance < 0
                                  ? 'Gastaste de más: DIAPSA te lo reembolsa.'
                                  : 'Sin diferencia.'}
                        </p>
                    </div>
                </dl>
            </CardContent>
        </Card>
    );
}
