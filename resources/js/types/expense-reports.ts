import type { ExpenseTypeOption } from './catalogs';

export type ExpenseReportStatus =
    | 'draft'
    | 'submitted'
    | 'approved'
    | 'rejected';

export type PendingExpenseReportApproval = {
    value: 'coordinator' | 'manager';
    label: string;
};

export type ExpenseReportReviewItem = {
    id: number;
    sequence: number;
    requisition: string | null;
    is_deductible: boolean;
    requester: string | null;
    submitted_at: string | null;
    stage: string | null;
    total: string;
};

export type ReceiptType = 'cfdi_invoice' | 'non_fiscal_receipt' | 'no_receipt';

export type ReceiptTypeOption = {
    value: ReceiptType;
    label: string;
};

/**
 * A report of a requisition, as its list and its page show it.
 */
export type ExpenseReportSummary = {
    id: number;
    sequence: number;
    status: ExpenseReportStatus;
    status_label: string;
    submitted_at: string | null;
    total: string;
};

/**
 * An invoice or ticket of a report.
 */
export type Expense = {
    id: number;
    line_number: number;
    expense_type_id: number;
    expense_type: string | null;
    receipt_type: ReceiptType;
    receipt_type_label: string;
    invoice_number: string | null;
    cfdi_uuid: string | null;
    issuer_rfc: string | null;
    vendor_name: string;
    incurred_on: string;
    subtotal: string;
    tax_amount: string;
    total_amount: string;
    justification: string | null;
    people_count: number | null;
    has_receipt: boolean;
    has_xml: boolean;
};

/**
 * What was authorized against what has been reported for one expense type. A negative available amount means
 * it went over budget.
 */
export type BudgetRow = {
    expense_type_id: number;
    expense_type: string;
    budgeted: string;
    spent: string;
    available: string;
};

/**
 * The budget of the requisition against everything reported so far, and the balance against the deposits.
 * A positive balance is money the requester gives back; a negative one, money DIAPSA owes them.
 */
export type BudgetComparison = {
    rows: BudgetRow[];
    budgeted: string;
    spent: string;
    deposited: string;
    balance: string;
};

export type ExpenseFormOptions = {
    expenseTypes: (ExpenseTypeOption & { cap_per_person: string | null })[];
    receiptTypes: ReceiptTypeOption[];
};
