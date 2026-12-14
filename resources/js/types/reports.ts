export type ProjectSpendingAmounts = {
    authorized: string;
    deposited: string;
    spent: string;
    difference: string;
};

export type ProjectSpending = ProjectSpendingAmounts & {
    id: number;
    code: string;
    name: string;
    requisitions: number;
    expense_types: {
        name: string;
        authorized: string;
        spent: string;
        difference: string;
    }[];
};

export type ReportPeriod = { from: string; to: string };

export type PendingBalanceSituation = 'not_reported' | 'in_review' | 'ready';

export type PendingBalance = {
    id: number;
    number: string;
    is_deductible: boolean;
    requester: string | null;
    project: string | null;
    ends_on: string;
    due_on: string;
    is_overdue: boolean;
    situation: PendingBalanceSituation;
    deposited: string;
    spent: string;
    pending_balance: string;
};

export type PendingBalancesSummary = {
    unreported: string;
    overdue: number;
    ready: number;
};
