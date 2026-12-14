import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { NonDeductibleBadge } from '@/components/requisitions/non-deductible-badge';
import { store as requestPdf } from '@/actions/App/Http/Controllers/RequisitionPdfController';
import { DocumentPdfButton } from '@/components/document-pdf-button';
import { RequisitionStatusBadge } from '@/components/requisitions/requisition-status-badge';
import { formatCurrency, formatDateRange } from '@/lib/catalogs';
import { cn } from '@/lib/utils';
import { show } from '@/routes/requisitions';
import type { RequisitionListItem } from '@/types';

/**
 * Requisitions as rows that open with a click anywhere. The columns follow the width of the list, not of the screen:
 * on a phone, or in a narrow block of the panel, each row folds into a card with the same data.
 * With showsPdf each row also downloads its PDF; the button sits over the row, not inside the link, so it does not open it.
 */
export function RequisitionList({
    label,
    requisitions,
    showsRequester = false,
    showsPdf = false,
}: {
    label: string;
    requisitions: RequisitionListItem[];
    showsRequester?: boolean;
    showsPdf?: boolean;
}) {
    const columnsByLayout = {
        requester:
            '@4xl:grid-cols-[minmax(0,1.7fr)_minmax(0,1fr)_9.5rem_9.5rem_6rem_1rem]',
        requesterAndPdf:
            '@4xl:grid-cols-[minmax(0,1.7fr)_minmax(0,1fr)_9.5rem_9.5rem_6rem_2.25rem_1rem]',
        own: '@4xl:grid-cols-[minmax(0,1fr)_11rem_10rem_7.5rem_1rem]',
        ownAndPdf:
            '@4xl:grid-cols-[minmax(0,1fr)_11rem_10rem_7.5rem_2.25rem_1rem]',
    };
    const columns =
        columnsByLayout[
            `${showsRequester ? 'requester' : 'own'}${showsPdf ? 'AndPdf' : ''}` as keyof typeof columnsByLayout
        ];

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
                {showsPdf && <span className="sr-only">PDF</span>}
            </div>
            <ul aria-label={label} className="divide-y">
                {requisitions.map((requisition) => (
                    <li key={requisition.id} className="relative">
                        <Link
                            href={show(requisition)}
                            className={cn(
                                'group grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1.5 px-4 py-4 text-sm transition-colors outline-none hover:bg-muted/50 focus-visible:bg-muted/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset @4xl:gap-x-4 @4xl:px-5 @4xl:py-3.5',
                                showsPdf && 'pr-14 @4xl:pr-5',
                                columns,
                            )}
                        >
                            <span className="contents min-w-0 gap-0.5 @4xl:grid">
                                <span className="order-1 flex min-w-0 items-center gap-1.5">
                                    <span className="truncate font-mono text-[0.8125rem] font-semibold tracking-tight">
                                        {requisition.number}
                                    </span>
                                    {requisition.is_deductible === false && (
                                        <NonDeductibleBadge className="shrink-0" />
                                    )}
                                </span>
                                <span className="order-3 col-span-2 line-clamp-2 text-muted-foreground">
                                    {requisition.service_description}
                                </span>
                            </span>
                            {showsRequester && (
                                <span className="order-4 col-span-2 truncate @4xl:order-none @4xl:col-span-1">
                                    {requisition.requester}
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
                            {showsPdf && (
                                <span
                                    aria-hidden="true"
                                    className="hidden @4xl:block"
                                />
                            )}
                            <ChevronRight
                                aria-hidden="true"
                                className="hidden size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5 motion-reduce:transition-none @4xl:block"
                            />
                        </Link>
                        {showsPdf && (
                            <DocumentPdfButton
                                iconOnly
                                request={requestPdf(requisition.id)}
                                itemName={requisition.number}
                                className="absolute top-1/2 right-3 -translate-y-1/2 @4xl:right-[3.25rem]"
                            />
                        )}
                    </li>
                ))}
            </ul>
        </div>
    );
}
