import { Head } from '@inertiajs/react';
import { CircleCheck } from 'lucide-react';
import { PendingDecisionList } from '@/components/authorizations/pending-decision-list';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { SectionHeading } from '@/components/section-heading';
import { formatDateRange } from '@/lib/catalogs';
import { index } from '@/routes/authorizations';
import { show as showExpenseReport } from '@/routes/expense-reports';
import { show } from '@/routes/requisitions';
import type { AuthorizationListItem, ExpenseReportReviewItem } from '@/types';

/**
 * Requisitions and expense reports awaiting the signed-in user's decision.
 */
export default function AuthorizationsIndex({
    requisitions,
    expenseReports,
}: {
    requisitions: AuthorizationListItem[];
    expenseReports: ExpenseReportReviewItem[];
}) {
    return (
        <>
            <Head title="Autorizaciones" />

            <div className="flex h-full flex-1 flex-col gap-8 p-4 md:p-6">
                <PageHeader
                    title="Autorizaciones"
                    description="Requisiciones y comprobaciones que esperan tu decisión, primero las que llevan más tiempo."
                />

                <section
                    aria-labelledby="pending-requisitions-title"
                    className="grid gap-3"
                >
                    <SectionHeading
                        id="pending-requisitions-title"
                        title="Requisiciones por autorizar"
                        count={requisitions.length}
                    />
                    {requisitions.length === 0 ? (
                        <EmptyState
                            icon={CircleCheck}
                            tone="done"
                            title="No tienes requisiciones pendientes"
                        />
                    ) : (
                        <PendingDecisionList
                            label="Requisiciones por autorizar"
                            decisions={requisitions.map((requisition) => ({
                                id: requisition.id,
                                href: show.url(requisition),
                                title: requisition.number,
                                isNonDeductible:
                                    requisition.is_deductible === false,
                                requester: requisition.requester,
                                detail: `${formatDateRange(requisition.starts_on, requisition.ends_on)} · ${requisition.service_description}`,
                                stage: requisition.stage,
                                submittedAt: requisition.submitted_at,
                                total: requisition.total,
                            }))}
                        />
                    )}
                </section>

                <section
                    aria-labelledby="pending-reports-title"
                    className="grid gap-3"
                >
                    <SectionHeading
                        id="pending-reports-title"
                        title="Comprobaciones por revisar"
                        count={expenseReports.length}
                    />
                    {expenseReports.length === 0 ? (
                        <EmptyState
                            icon={CircleCheck}
                            tone="done"
                            title="No tienes comprobaciones pendientes"
                        />
                    ) : (
                        <PendingDecisionList
                            label="Comprobaciones por revisar"
                            decisions={expenseReports.map((report) => ({
                                id: report.id,
                                href: showExpenseReport.url(report.id),
                                title: [
                                    report.requisition,
                                    `Comprobación ${report.sequence}`,
                                ]
                                    .filter(Boolean)
                                    .join(' · '),
                                isNonDeductible: report.is_deductible === false,
                                requester: report.requester,
                                stage: report.stage,
                                submittedAt: report.submitted_at,
                                total: report.total,
                            }))}
                        />
                    )}
                </section>
            </div>
        </>
    );
}

AuthorizationsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Autorizaciones',
            href: index(),
        },
    ],
};
