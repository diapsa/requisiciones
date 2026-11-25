export type RequisitionStatus =
    | 'draft'
    | 'submitted'
    | 'approved'
    | 'rejected'
    | 'advance_received'
    | 'closed'
    | 'cancelled';

/**
 * A catalog record that goes in the folio, such as a business unit (SALT) or a project.
 */
export type CodeOption = {
    id: number;
    code: string;
    name: string;
};

export type NamedOption = {
    id: number;
    name: string;
};

/**
 * An active bank account of the requester, shown as "BBVA ••••4321".
 */
export type BankAccountOption = {
    id: number;
    label: string;
};

export type RequisitionFormOptions = {
    businessUnits: CodeOption[];
    projects: CodeOption[];
    departments: NamedOption[];
    bankAccounts: BankAccountOption[];
};

/**
 * Which requisitions the list shows: the user's own, their team's (coordinators) or all of them.
 */
export type RequisitionScope = 'own' | 'team' | 'all';

export type RequisitionScopeOption = {
    value: RequisitionScope;
    label: string;
};

export type RequisitionListItem = {
    id: number;
    number: string;
    status: RequisitionStatus;
    status_label: string;
    requester: string | null;
    project: Pick<CodeOption, 'code' | 'name'> | null;
    service_description: string;
    starts_on: string;
    ends_on: string;
    total: string;
};

/**
 * The trip data of a draft, as the edit form needs it.
 */
export type RequisitionFormValues = {
    id: number;
    number: string;
    sequence: number;
    business_unit_id: number;
    project_id: number;
    department_id: number;
    bank_account_id: number;
    service_description: string;
    starts_on: string;
    ends_on: string;
};

export type RequisitionDetail = {
    id: number;
    number: string;
    status: RequisitionStatus;
    status_label: string;
    requester: string | null;
    business_unit: Pick<CodeOption, 'code' | 'name'> | null;
    project: Pick<CodeOption, 'code' | 'name'> | null;
    department: string | null;
    bank_account: string | null;
    service_description: string;
    requested_on: string;
    starts_on: string;
    ends_on: string;
    total: string;
};
