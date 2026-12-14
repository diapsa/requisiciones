import type { Booking } from './requisitions';

export type Department = {
    id: number;
    name: string;
    requisitions_count: number;
};

export type BusinessUnit = {
    id: number;
    code: string;
    name: string;
    requisitions_count: number;
};

export type Project = {
    id: number;
    code: string;
    name: string;
    requisitions_count: number;
};

/**
 * A service a vehicle needs every so many kilometers or months. The server works out when it is due; what remains is
 * negative once it is overdue.
 */
export type ScheduledService = {
    id: number;
    name: string;
    interval_km: number | null;
    interval_months: number | null;
    baseline_on: string;
    baseline_km: number;
    last_on: string;
    last_km: number;
    due_on: string | null;
    due_km: number | null;
    remaining_days: number | null;
    remaining_km: number | null;
    status: 'on_time' | 'soon' | 'overdue';
};

/**
 * A vehicle with services that are close or overdue, for the panel.
 */
export type VehicleWithDueServices = {
    id: number;
    model: string;
    plate_number: string | null;
    service_warnings: ScheduledService[];
};

export type VehicleMaintenance = {
    id: number;
    type: 'preventive' | 'corrective';
    type_label: string;
    performed_on: string;
    odometer_km: number;
    description: string;
    workshop: string | null;
    cost: string | null;
    has_receipt: boolean;
    services: { id: number; name: string }[];
    registered_by: string | null;
};

export type Vehicle = {
    id: number;
    model: string;
    plate_number: string | null;
    tank_capacity_liters: string;
    km_per_liter: string;
    is_active: boolean;
    requisitions_count: number;
    maintenances_count: number;
    scheduled_services_count: number;
    items_count: number;
    item_events_count: number;
    /** Articles of its inventory that are broken or missing. */
    items_to_replace_count: number;
    bookings: Booking[];
    service_warnings: ScheduledService[];
    insurance_expires_on: string | null;
    verification_expires_on: string | null;
    /** Insurance or verification close to expiring or already expired; empty for an inactive vehicle. */
    document_warnings: DocumentWarning[];
};

/**
 * Insurance or verification that expires within 15 days, or already expired. remaining_days is negative once it
 * expired. It only warns.
 */
export type DocumentWarning = {
    document: 'insurance' | 'verification';
    name: string;
    expires_on: string;
    remaining_days: number;
    status: 'soon' | 'overdue';
};

/**
 * A vehicle with insurance or verification close to expiring or already expired, for the panel.
 */
export type VehicleWithExpiringDocuments = {
    id: number;
    model: string;
    plate_number: string | null;
    document_warnings: DocumentWarning[];
};

/**
 * What every page about a vehicle shows on top.
 */
export type VehicleHeading = {
    id: number;
    model: string;
    plate_number: string | null;
    is_active: boolean;
    current_km: number | null;
    /** Services that are close or overdue. */
    service_warnings_count: number;
    /** Articles of its inventory that are broken or missing. */
    items_to_replace_count: number;
};

export type CalculationMethod =
    | 'fuel_by_distance'
    | 'per_person_meals'
    | 'per_person_daily'
    | 'per_night'
    | 'fixed';

export type ExpenseType = {
    id: number;
    code: string;
    name: string;
    calculation_method: CalculationMethod;
    default_unit: string;
    cap_per_person: string | null;
    is_requestable: boolean;
    sort_order: number;
    expense_rates_count: number;
    requisition_items_count: number;
    expenses_count: number;
};

export type ExpenseTypeOption = Pick<ExpenseType, 'id' | 'name'>;

export type ExpenseRate = {
    id: number;
    expense_type_id: number;
    name: string;
    amount: string;
    valid_from: string;
    valid_until: string | null;
    expense_type: ExpenseTypeOption;
};

export type BankAccountType = 'debit_card' | 'account' | 'clabe';

export type UserOption = {
    id: number;
    name: string;
};

export type BankAccount = {
    id: number;
    user: UserOption;
    bank_name: string;
    account_holder: string;
    account_type: BankAccountType;
    account_number_last_digits: string;
    is_active: boolean;
    requisitions_count: number;
};
