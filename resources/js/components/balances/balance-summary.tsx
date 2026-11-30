import { formatCurrency } from '@/lib/catalogs';
import type { BalanceSummary as BalanceSummaryTotals } from '@/types';

/**
 * Totals the manager still has to move: advances to deposit, expenses to reimburse and money to recover.
 */
export function BalanceSummary({ summary }: { summary: BalanceSummaryTotals }) {
    const cards = [
        {
            label: 'Por depositar',
            description: 'Anticipos autorizados sin depositar.',
            amount: summary.to_deposit,
        },
        {
            label: 'Por reembolsar',
            description: 'Gastos que DIAPSA debe a los empleados.',
            amount: summary.to_reimburse,
        },
        {
            label: 'Por recuperar',
            description: 'Anticipo sobrante que los empleados regresan.',
            amount: summary.to_recover,
        },
    ];

    return (
        <dl className="grid gap-3 sm:grid-cols-3">
            {cards.map((card) => (
                <div
                    key={card.label}
                    className="grid gap-1 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
                >
                    <dt className="text-sm font-medium text-muted-foreground">
                        {card.label}
                    </dt>
                    <dd className="text-2xl font-semibold tabular-nums">
                        {formatCurrency(card.amount)}
                    </dd>
                    <dd className="text-xs text-muted-foreground">
                        {card.description}
                    </dd>
                </div>
            ))}
        </dl>
    );
}
