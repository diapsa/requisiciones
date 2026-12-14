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
                <h2 className="font-semibold">Autorizado contra comprobado</h2>
            </CardHeader>
            <CardContent className="grid gap-5">
                <ul
                    aria-label="Autorizado contra comprobado por rubro"
                    className="grid gap-4"
                >
                    {budget.rows.map((row) => (
                        <BudgetRow key={row.expense_type_id} row={row} />
                    ))}
                </ul>
                <div className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 border-t pt-4 text-sm">
                    <p className="font-semibold">Total</p>
                    <p className="text-muted-foreground tabular-nums">
                        <span className="font-semibold text-foreground">
                            {formatCurrency(budget.spent)}
                        </span>{' '}
                        de {formatCurrency(budget.budgeted)}
                    </p>
                </div>

                <dl className="grid gap-4 rounded-lg border bg-muted/30 p-4 text-sm sm:grid-cols-3">
                    <div className="grid content-start gap-1">
                        <dt className="text-muted-foreground">
                            Anticipo recibido
                        </dt>
                        <dd className="text-lg font-semibold tabular-nums">
                            {formatCurrency(budget.deposited)}
                        </dd>
                    </div>
                    <div className="grid content-start gap-1">
                        <dt className="text-muted-foreground">Comprobado</dt>
                        <dd className="text-lg font-semibold tabular-nums">
                            {formatCurrency(budget.spent)}
                        </dd>
                    </div>
                    <div className="grid content-start gap-1">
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

/**
 * One expense type: how much of its budget is already reported and what is left or exceeded.
 */
function BudgetRow({ row }: { row: BudgetComparison['rows'][number] }) {
    const budgeted = Number(row.budgeted);
    const spent = Number(row.spent);
    const available = Number(row.available);
    const isOver = available < 0;
    const percentage =
        budgeted > 0
            ? Math.min(100, (spent / budgeted) * 100)
            : spent > 0
              ? 100
              : 0;

    return (
        <li className="grid gap-1.5 text-sm">
            <div className="flex flex-wrap items-baseline justify-between gap-x-4">
                <p className="font-medium">{row.expense_type}</p>
                <p className="text-muted-foreground tabular-nums">
                    <span className="font-medium text-foreground">
                        {formatCurrency(row.spent)}
                    </span>{' '}
                    de {formatCurrency(row.budgeted)}
                </p>
            </div>
            <div
                aria-hidden="true"
                className="h-2 overflow-hidden rounded-full bg-muted"
            >
                <div
                    className={cn(
                        'h-full rounded-full',
                        isOver ? 'bg-red-500' : 'bg-emerald-500',
                    )}
                    style={{ width: `${percentage}%` }}
                />
            </div>
            <p
                className={cn(
                    'text-xs tabular-nums',
                    isOver
                        ? 'font-medium text-red-600 dark:text-red-400'
                        : 'text-muted-foreground',
                )}
            >
                {isOver
                    ? `Excedido ${formatCurrency(String(-available))}`
                    : `Disponible ${formatCurrency(row.available)}`}
            </p>
        </li>
    );
}
