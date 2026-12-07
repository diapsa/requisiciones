import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { RequisitionStatusBadge } from '@/components/requisitions/requisition-status-badge';
import { formatCurrency, formatDateRange } from '@/lib/catalogs';
import { cn } from '@/lib/utils';
import { show } from '@/routes/requisitions';
import type { RequisitionListItem } from '@/types';

/**
 * Requisitions as rows that open with a click anywhere. The columns follow the width of the list, not of the screen:
 * on a phone, or in a narrow block of the panel, each row folds into a card with the same data.
 */
export function RequisitionList({
    label,
    requisitions,
    showsRequester = false,
}: {
    label: string;
    requisitions: RequisitionListItem[];
    showsRequester?: boolean;
}) {
    const columns = showsRequester
        ? '@4xl:grid-cols-[minmax(0,1.7fr)_minmax(0,1fr)_9.5rem_9.5rem_6rem_1rem]'
        : '@4xl:grid-cols-[minmax(0,1fr)_11rem_10rem_7.5rem_1rem]';

    return (
        <div className="@container overflow-hidden rounded-xl border bg-card shadow-xs">
            <div
                aria-hidden="true"
                className={cn(
                    'hidden gap-x-4 border-b bg-muted/50 px-5 py-2.5 text-xs font-medium text-muted-foreground @4xl:grid',
                    columns,
                )}
            >
                <span>Requisición</span>
                {showsRequester && <span>Solicitante</span>}
                <span>Fechas</span>
                <span>Estado</span>
                <span className="text-right">Total</span>
            </div>
            <ul aria-label={label} className="divide-y">
                {requisitions.map((requisition) => (
                    <li key={requisition.id}>
                        <Link
                            href={show(requisition)}
                            className={cn(
                                'group grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1.5 px-4 py-4 text-sm transition-colors outline-none hover:bg-muted/50 focus-visible:bg-muted/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset @4xl:gap-x-4 @4xl:px-5 @4xl:py-3.5',
                                columns,
                            )}
                        >
                            <span className="contents min-w-0 gap-0.5 @4xl:grid">
                                <span className="order-1 truncate font-mono text-[0.8125rem] font-semibold tracking-tight">
                                    {requisition.number}
                                </span>
                                <span className="order-3 col-span-2 line-clamp-2 text-muted-foreground">
                                    {requisition.service_description}
                                </span>
                            </span>
                            {showsRequester && (
                                <span className="order-4 col-span-2 truncate @4xl:order-none @4xl:col-span-1">
                                    {requisition.requester ?? '—'}
                                </span>
                            )}
                            <span className="order-5 text-muted-foreground tabular-nums @4xl:order-none @4xl:text-foreground">
                                {formatDateRange(
                                    requisition.starts_on,
                                    requisition.ends_on,
                                )}
                            </span>
                            <span className="order-2 justify-self-end @4xl:order-none @4xl:justify-self-start">
                                <RequisitionStatusBadge
                                    status={requisition.status}
                                    label={requisition.status_label}
                                />
                            </span>
                            <span className="order-6 text-right @4xl:order-none">
                                <span className="sr-only">Total</span>
                                <span className="text-base font-semibold tabular-nums @4xl:text-sm">
                                    {formatCurrency(requisition.total)}
                                </span>
                            </span>
                            <ChevronRight
                                aria-hidden="true"
                                className="hidden size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5 motion-reduce:transition-none @4xl:block"
                            />
                        </Link>
                    </li>
                ))}
            </ul>
        </div>
    );
}
