import { Link } from '@inertiajs/react';
import { ArrowRight, Clock } from 'lucide-react';
import { InitialsAvatar } from '@/components/initials-avatar';
import { NonDeductibleBadge } from '@/components/requisitions/non-deductible-badge';
import { formatCurrency, formatDaysAgo } from '@/lib/catalogs';

export type PendingDecision = {
    id: number;
    href: string;
    title: string;
    /** An NC requisition, or a report of one, shows the NC tag next to its title. */
    isNonDeductible?: boolean;
    requester: string | null;
    detail?: string;
    stage?: string | null;
    submittedAt: string | null;
    total: string;
};

/**
 * What waits for the signed-in user's decision, with who asks, how long it has waited and how much it is.
 * The whole row opens it; "Revisar" is always in view, also on a phone.
 */
export function PendingDecisionList({
    label,
    decisions,
}: {
    label: string;
    decisions: PendingDecision[];
}) {
    return (
        <div className="@container overflow-hidden rounded-xl border bg-card shadow-xs">
            <ul aria-label={label} className="divide-y">
                {decisions.map((decision) => (
                    <li key={decision.id}>
                        <Link
                            href={decision.href}
                            className="group grid grid-cols-[auto_minmax(0,1fr)] items-center gap-x-3 gap-y-3 px-4 py-4 text-sm transition-colors outline-none hover:bg-muted/50 focus-visible:bg-muted/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset @2xl:grid-cols-[auto_minmax(0,1fr)_auto_auto] @2xl:gap-x-5 @2xl:px-5"
                        >
                            <InitialsAvatar name={decision.requester} />
                            <span className="grid min-w-0 gap-0.5">
                                <span className="truncate font-semibold">
                                    {decision.requester ?? 'Sin solicitante'}
                                </span>
                                <span className="flex min-w-0 items-center gap-1.5">
                                    <span className="truncate font-mono text-xs text-muted-foreground">
                                        {decision.title}
                                    </span>
                                    {decision.isNonDeductible && (
                                        <NonDeductibleBadge className="shrink-0" />
                                    )}
                                </span>
                                {decision.detail && (
                                    <span className="truncate text-muted-foreground">
                                        {decision.detail}
                                    </span>
                                )}
                            </span>
                            <span className="col-span-2 flex items-baseline justify-between gap-4 @2xl:col-span-1 @2xl:grid @2xl:justify-items-end @2xl:gap-0.5">
                                <span className="text-lg font-semibold tracking-tight tabular-nums">
                                    {formatCurrency(decision.total)}
                                </span>
                                <span className="inline-flex items-center gap-1.5 text-xs whitespace-nowrap text-muted-foreground">
                                    <Clock
                                        className="size-3.5"
                                        aria-hidden="true"
                                    />
                                    {[
                                        decision.submittedAt &&
                                            `Enviada ${formatDaysAgo(decision.submittedAt)}`,
                                        decision.stage,
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </span>
                            </span>
                            <span className="col-span-2 inline-flex h-11 items-center justify-center gap-2 rounded-md border border-input bg-background px-4 font-medium transition-colors group-hover:border-primary group-hover:bg-primary group-hover:text-primary-foreground @2xl:col-span-1 @2xl:h-9">
                                Revisar
                                <ArrowRight
                                    className="size-4"
                                    aria-hidden="true"
                                />
                            </span>
                        </Link>
                    </li>
                ))}
            </ul>
        </div>
    );
}
