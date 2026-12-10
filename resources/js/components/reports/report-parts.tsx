import { ChartColumn, Download, Wallet } from 'lucide-react';
import { PageTabs } from '@/components/page-tabs';
import { Button } from '@/components/ui/button';
import { formatCurrency } from '@/lib/catalogs';
import { cn } from '@/lib/utils';
import { index as pendingBalances } from '@/routes/reports/pending-balances';
import { index as projectSpending } from '@/routes/reports/project-spending';

/**
 * The reports there are, as tabs.
 */
export function ReportTabs() {
    return (
        <PageTabs
            label="Reportes"
            tabs={[
                {
                    title: 'Gasto por proyecto',
                    href: projectSpending(),
                    icon: ChartColumn,
                },
                {
                    title: 'Saldos pendientes',
                    href: pendingBalances(),
                    icon: Wallet,
                },
            ]}
        />
    );
}

/**
 * Downloads the report on screen as an Excel file. A plain link, because the server answers with the file.
 */
export function ExcelDownloadButton({ href }: { href: string }) {
    return (
        <Button asChild variant="outline">
            <a href={href} download>
                <Download />
                Descargar Excel
            </a>
        </Button>
    );
}

export type SummaryCard = {
    label: string;
    value: string;
    description: string;
    isWarning?: boolean;
};

/**
 * The totals of a report, above its table.
 */
export function ReportSummary({ cards }: { cards: SummaryCard[] }) {
    return (
        <dl className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            {cards.map((card) => (
                <div
                    key={card.label}
                    className="grid gap-1 rounded-xl border bg-card p-5 shadow-xs"
                >
                    <dt className="text-sm font-medium text-muted-foreground">
                        {card.label}
                    </dt>
                    <dd
                        className={cn(
                            'text-2xl font-semibold tracking-tight tabular-nums',
                            card.isWarning && 'text-red-700 dark:text-red-400',
                        )}
                    >
                        {card.value}
                    </dd>
                    <dd className="text-xs text-muted-foreground">
                        {card.description}
                    </dd>
                </div>
            ))}
        </dl>
    );
}

/**
 * An amount in a table cell, in red when it is negative (spent more than authorized, or owed to the employee).
 */
export function Money({ amount }: { amount: string }) {
    return (
        <span
            className={cn(
                'tabular-nums',
                Number(amount) < 0 && 'text-red-700 dark:text-red-400',
            )}
        >
            {formatCurrency(amount)}
        </span>
    );
}
