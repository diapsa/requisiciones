import { CircleCheck, CircleDashed, CircleX, Undo2 } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import type { RequisitionApproval, RequisitionStatus } from '@/types';

const decisionAppearances: Record<
    RequisitionApproval['decision'],
    { icon: LucideIcon; tone: string }
> = {
    approved: {
        icon: CircleCheck,
        tone: 'text-emerald-600 dark:text-emerald-400',
    },
    confirmed: {
        icon: CircleCheck,
        tone: 'text-emerald-600 dark:text-emerald-400',
    },
    rejected: { icon: CircleX, tone: 'text-red-600 dark:text-red-400' },
    not_received: { icon: CircleX, tone: 'text-red-600 dark:text-red-400' },
    returned: { icon: Undo2, tone: 'text-amber-600 dark:text-amber-400' },
};

const decidedAtFormatter = new Intl.DateTimeFormat('es-MX', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

/**
 * Who decided what and when, in order. A sent requisition also shows that it is waiting.
 */
export function RequisitionApprovalsCard({
    approvals,
    status,
}: {
    approvals: RequisitionApproval[];
    status: RequisitionStatus;
}) {
    const isWaiting = status === 'submitted';

    return (
        <Card>
            <CardHeader>
                <h3 className="font-semibold">Autorizaciones</h3>
            </CardHeader>
            <CardContent>
                <ol className="grid gap-4">
                    {approvals.map((approval) => {
                        const appearance =
                            decisionAppearances[approval.decision];
                        const DecisionIcon = appearance.icon;

                        return (
                            <li key={approval.id} className="flex gap-3">
                                <DecisionIcon
                                    className={cn(
                                        'mt-0.5 size-5 shrink-0',
                                        appearance.tone,
                                    )}
                                />
                                <div className="grid gap-0.5 text-sm">
                                    <p>
                                        <span className="font-medium">
                                            {approval.approver ?? 'Alguien'}
                                        </span>{' '}
                                        <span className="text-muted-foreground">
                                            ({approval.stage})
                                        </span>{' '}
                                        {approval.decision_label.toLowerCase()}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {decidedAtFormatter.format(
                                            new Date(approval.decided_at),
                                        )}
                                    </p>
                                    {approval.comments && (
                                        <p className="mt-1 rounded-md bg-muted px-3 py-2 text-sm">
                                            {approval.comments}
                                        </p>
                                    )}
                                </div>
                            </li>
                        );
                    })}

                    {isWaiting && (
                        <li className="flex gap-3 text-sm text-muted-foreground">
                            <CircleDashed className="mt-0.5 size-5 shrink-0" />
                            <p>
                                {approvals.length === 0
                                    ? 'En espera de la autorización del coordinador.'
                                    : 'En espera de la autorización final del gerente.'}
                            </p>
                        </li>
                    )}
                </ol>
            </CardContent>
        </Card>
    );
}
