import { Check, X } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { RequisitionApproval, RequisitionStatus } from '@/types';

const steps = [
    'Solicitud',
    'Coordinador',
    'Gerente',
    'Depósito',
    'Comprobación',
    'Cierre',
];

/**
 * Index of the step the requisition is on; past the last one when it is closed and null when it was cancelled.
 */
function currentStep(
    status: RequisitionStatus,
    pendingStage: string | null,
    approvals: RequisitionApproval[],
): number | null {
    switch (status) {
        case 'draft':
            return 0;
        case 'submitted':
            return Math.max(steps.indexOf(pendingStage ?? ''), 1);
        case 'rejected':
            return Math.max(
                steps.indexOf(
                    approvals.findLast(
                        (approval) => approval.decision === 'rejected',
                    )?.stage ?? '',
                ),
                1,
            );
        case 'approved':
            return 3;
        case 'advance_received':
            return 4;
        case 'closed':
            return steps.length;
        case 'cancelled':
            return null;
    }
}

/**
 * The way of a requisition from the request to the closing, and where it is now.
 */
export function RequisitionProgress({
    status,
    pendingStage,
    approvals,
}: {
    status: RequisitionStatus;
    pendingStage: string | null;
    approvals: RequisitionApproval[];
}) {
    const current = currentStep(status, pendingStage, approvals);

    if (current === null) {
        return null;
    }

    const isRejected = status === 'rejected';
    const currentLabel = steps[Math.min(current, steps.length - 1)];

    return (
        <div className="grid gap-3">
            <p className="text-sm sm:hidden">
                <span className="text-muted-foreground">
                    Paso {Math.min(current + 1, steps.length)} de {steps.length}
                    :
                </span>{' '}
                <span className="font-medium">
                    {currentLabel}
                    {isRejected && ' · rechazada'}
                </span>
            </p>
            <ol
                aria-label="Avance de la requisición"
                className="grid grid-cols-6 gap-1.5 sm:gap-2"
            >
                {steps.map((step, position) => {
                    const isDone = position < current;
                    const isCurrent = position === current;

                    return (
                        <li
                            key={step}
                            aria-current={isCurrent ? 'step' : undefined}
                            className="grid content-start gap-2"
                        >
                            <span
                                aria-hidden="true"
                                className={cn(
                                    'h-1.5 rounded-full bg-muted',
                                    isDone && 'bg-emerald-500',
                                    isCurrent && 'bg-brand-orange',
                                    isCurrent && isRejected && 'bg-red-500',
                                )}
                            />
                            <span
                                className={cn(
                                    'sr-only items-center gap-1 text-xs text-muted-foreground sm:not-sr-only sm:flex',
                                    isCurrent &&
                                        'font-semibold text-foreground',
                                )}
                            >
                                {isDone && (
                                    <Check
                                        aria-hidden="true"
                                        className="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400"
                                    />
                                )}
                                {isCurrent && isRejected && (
                                    <X
                                        aria-hidden="true"
                                        className="size-3.5 shrink-0 text-red-600 dark:text-red-400"
                                    />
                                )}
                                {step}
                                <span className="sr-only">
                                    {isDone && ' (listo)'}
                                    {isCurrent && isRejected && ' (rechazada)'}
                                </span>
                            </span>
                        </li>
                    );
                })}
            </ol>
        </div>
    );
}
