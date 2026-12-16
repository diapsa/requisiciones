import { Link } from '@inertiajs/react';
import {
    ChevronRight,
    CircleX,
    FilePen,
    HandCoins,
    ReceiptText,
    Undo2,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { formatCurrency, formatDate, formatDaysAgo } from '@/lib/catalogs';
import { cn } from '@/lib/utils';
import { show as showExpenseReport } from '@/routes/expense-reports';
import { show } from '@/routes/requisitions';
import type { AttentionItem } from '@/types';

const urgentTone = 'bg-red-500/10 text-red-700 dark:text-red-300';
const pendingTone = 'bg-brand-orange/15 text-amber-800 dark:text-brand-orange';
const quietTone = 'bg-muted text-muted-foreground';

const appearances: Record<
    AttentionItem['type'],
    { icon: LucideIcon; tone: string }
> = {
    returned: { icon: Undo2, tone: urgentTone },
    report_rejected: { icon: CircleX, tone: urgentTone },
    refund_rejected: { icon: CircleX, tone: urgentTone },
    report_due: { icon: ReceiptText, tone: pendingTone },
    report_draft: { icon: ReceiptText, tone: pendingTone },
    refund: { icon: HandCoins, tone: pendingTone },
    deposit: { icon: HandCoins, tone: pendingTone },
    draft: { icon: FilePen, tone: quietTone },
};

/**
 * What to do, in the words of the requester, and why it is on the list.
 */
function texts(item: AttentionItem): { action: string; reason: string } {
    const when = item.date ? formatDaysAgo(item.date) : '';

    switch (item.type) {
        case 'returned':
            return {
                action: 'Corrige la requisición y vuelve a enviarla',
                reason: item.detail ?? `Te la devolvieron ${when}`,
            };
        case 'report_rejected':
            return {
                action: `Revisa por qué rechazaron la comprobación ${item.report_sequence}`,
                reason: `Rechazada ${when}`,
            };
        case 'refund_rejected':
            return {
                action: 'Registra otra vez la devolución del sobrante',
                reason: item.detail ?? `Te la rechazaron ${when}`,
            };
        case 'report_due':
            return {
                action: 'Comprueba los gastos del viaje',
                reason: item.date
                    ? `El viaje terminó el ${formatDate(item.date.slice(0, 10))}`
                    : 'El viaje ya terminó',
            };
        case 'report_draft':
            return {
                action: `Termina y envía la comprobación ${item.report_sequence}`,
                reason: `Último cambio ${when}`,
            };
        case 'refund':
            return {
                action: 'Regresa el sobrante y registra la devolución',
                reason: item.amount
                    ? `Te sobraron ${formatCurrency(item.amount)}`
                    : 'Te sobró anticipo',
            };
        case 'deposit':
            return {
                action: 'Registra el depósito cuando lo recibas',
                reason: 'Ya está autorizada',
            };
        case 'draft':
            return {
                action: 'Termina y envía el borrador',
                reason: `Último cambio ${when}`,
            };
    }
}

/**
 * The user's own pending work, the most urgent first. Each row goes straight to where it is done.
 */
export function AttentionList({ items }: { items: AttentionItem[] }) {
    return (
        <ul
            aria-label="Requieren tu atención"
            className="divide-y overflow-hidden rounded-xl border bg-card shadow-xs"
        >
            {items.map((item) => {
                const { icon: Icon, tone } = appearances[item.type];
                const { action, reason } = texts(item);

                return (
                    <li key={`${item.type}-${item.requisition_id}`}>
                        <Link
                            href={
                                item.expense_report_id
                                    ? showExpenseReport(item.expense_report_id)
                                    : show(item.requisition_id)
                            }
                            className="group flex items-center gap-3 px-4 py-3.5 text-sm transition-colors outline-none hover:bg-muted/50 focus-visible:bg-muted/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset md:gap-4 md:px-5"
                        >
                            <span
                                className={cn(
                                    'flex size-9 shrink-0 items-center justify-center rounded-full',
                                    tone,
                                )}
                            >
                                <Icon className="size-4" aria-hidden="true" />
                            </span>
                            <span className="grid min-w-0 flex-1 gap-0.5">
                                <span className="font-medium text-pretty">
                                    {action}
                                </span>
                                <span className="line-clamp-2 text-muted-foreground">
                                    {reason}
                                </span>
                                <span className="truncate text-xs text-muted-foreground">
                                    <span className="font-mono">
                                        {item.number}
                                    </span>
                                    {item.project && ` · ${item.project}`}
                                </span>
                            </span>
                            <ChevronRight
                                aria-hidden="true"
                                className="size-4 shrink-0 text-muted-foreground transition-transform group-hover:translate-x-0.5 motion-reduce:transition-none"
                            />
                        </Link>
                    </li>
                );
            })}
        </ul>
    );
}
