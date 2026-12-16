import type { BalanceSummary } from './balances';

/**
 * What the requester has to do to move one of their requisitions forward.
 */
export type AttentionItem = {
    type:
        | 'returned'
        | 'report_rejected'
        | 'refund_rejected'
        | 'report_due'
        | 'report_draft'
        | 'refund'
        | 'deposit'
        | 'draft';
    requisition_id: number;
    number: string;
    project: string | null;
    expense_report_id: number | null;
    report_sequence: number | null;
    /** The comment of whoever returned it or rejected the refund. */
    detail: string | null;
    /** The leftover to return. */
    amount: string | null;
    date: string | null;
};

/**
 * The user's own requisitions by what they are waiting for.
 */
export type DashboardCounts = {
    in_approval: number;
    awaiting_deposit: number;
    to_report: number;
};

/**
 * What waits for the decision of a coordinator, a manager or an administrator.
 */
export type DashboardApprovals = {
    requisitions_count: number;
    expense_reports_count: number;
    oldest: {
        id: number;
        number: string;
        requester: string | null;
        submitted_at: string | null;
        total: string;
    }[];
};

/**
 * The money whoever closes settlements still has to move.
 */
export type DashboardBalances = {
    summary: BalanceSummary;
    ready_to_settle: number;
};
