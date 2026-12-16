export type PendingDeposit = {
    id: number;
    number: string;
    is_deductible: boolean;
    requester: string | null;
    project: { code: string; name: string } | null;
    starts_on: string;
    ends_on: string;
    approved_amount: string;
    deposited_amount: string;
    missing_amount: string;
    bank_account: { bank_name: string; account_number: string } | null;
};

export type PendingSettlement = {
    id: number;
    number: string;
    is_deductible: boolean;
    requester: string | null;
    project: { code: string; name: string } | null;
    advances: string;
    approved_expenses: string;
    balance: string;
    pending_balance: string;
    /** What the requester says they already returned, until the manager closes it. */
    refund_to_review: string | null;
};

export type BalanceSummary = {
    to_deposit: string;
    to_reimburse: string;
    to_recover: string;
};
