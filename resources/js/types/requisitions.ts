import type { CalculationMethod, ScheduledService } from './catalogs';
import type { VehicleItemStatus } from './equipment';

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
    vehicles: VehicleOption[];
    bankAccounts: BankAccountOption[];
};

/**
 * Which requisitions the list shows: the user's own or, for coordinators and managers, all of them.
 */
export type RequisitionScope = 'own' | 'all';

export type RequisitionScopeOption = {
    value: RequisitionScope;
    label: string;
};

/**
 * What the list is narrowed to. The search looks in the folio, the service, the project and the requester.
 */
export type RequisitionFilters = {
    search: string;
    status: RequisitionStatus | null;
    project: number | null;
    /** Only the deductible ones or only the NC ones. */
    type: 'deductible' | 'nc' | null;
    /** Trips that fall in these dates, even partly. */
    from: string | null;
    to: string | null;
    /** Only for everyone's list, like the business unit and the department. */
    requester: number | null;
    business_unit: number | null;
    department: number | null;
};

/**
 * The choices of the filters, only the ones the requisitions of the list use. The requester, the department and the
 * business unit come empty when they do not apply.
 */
export type RequisitionFilterOptions = {
    projects: { id: number; code: string; name: string }[];
    requesters: { id: number; name: string }[];
    departments: { id: number; name: string }[];
    businessUnits: { id: number; code: string; name: string }[];
};

/**
 * A status of the filter and how many requisitions of the scope and the search have it.
 */
export type RequisitionStatusOption = {
    value: RequisitionStatus;
    label: string;
    count: number;
};

export type RequisitionListItem = {
    id: number;
    number: string;
    is_deductible: boolean;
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
    vehicle_id: number | null;
    is_deductible: boolean;
    service_description: string;
    starts_on: string;
    ends_on: string;
};

export type RequisitionDetail = {
    id: number;
    number: string;
    is_deductible: boolean;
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
    /** Sum of the advances the requester registered as received. */
    deposited: string;
    /** End of the month the trip ends in, while the requisition still takes expense reports. */
    expense_report_due_on: string | null;
    is_expense_report_late: boolean;
    /** Who cancelled it, when and why; null unless it is cancelled. */
    cancellation: {
        cancelled_at: string | null;
        cancelled_by: string | null;
        reason: string | null;
    } | null;
};

export type PaymentMethod = 'transfer' | 'cash' | 'card';

export type SettlementPayment = {
    id: number;
    type_label: string;
    amount: string;
    paid_on: string;
    payment_method_label: string;
    reference: string | null;
    has_proof: boolean;
    /** A refund the requester registered and the manager still has to check. */
    is_under_review: boolean;
    /** A rejected refund no longer counts for the balance. */
    rejection: { reason: string | null; rejected_by: string | null } | null;
};

export type RequisitionSettlement = {
    advances: string;
    approved_expenses: string;
    balance: string;
    pending_balance: string;
    blocker: string | null;
    closed_at: string | null;
    closed_by: string | null;
    payments: SettlementPayment[];
};

export type PaymentMethodOption = {
    value: PaymentMethod;
    label: string;
};

/**
 * An advance the requester registered as received, oldest first.
 */
export type RequisitionDeposit = {
    id: number;
    paid_on: string;
    amount: string;
    payment_method: PaymentMethod;
    payment_method_label: string;
    reference: string | null;
    has_proof: boolean;
};

/**
 * An item of a requisition. Only the fields its calculation method uses are filled.
 */
export type RequisitionItem = {
    id: number;
    expense_type_id: number;
    expense_type: string | null;
    calculation_method: CalculationMethod | null;
    vehicle_id: number | null;
    vehicle: string | null;
    description: string | null;
    origin: string | null;
    destination: string | null;
    distance_km: string | null;
    tank_capacity_liters: string | null;
    km_per_liter: string | null;
    fuel_price_per_liter: string | null;
    people_count: number | null;
    days: number | null;
    meals_per_day: number | null;
    unit_price: string;
    quantity: string;
    unit: string;
    amount: string;
};

export type ExpenseRateOption = {
    id: number;
    name: string;
    amount: string;
};

export type RequestableExpenseType = {
    id: number;
    code: string;
    name: string;
    calculation_method: CalculationMethod;
    default_unit: string;
    rates: ExpenseRateOption[];
};

export type VehicleOption = {
    id: number;
    model: string;
    plate_number: string | null;
    tank_capacity_liters: string;
    km_per_liter: string;
    bookings: Booking[];
    service_warnings: ScheduledService[];
};

/**
 * The first and the last day of a trip.
 */
export type TripDates = { starts_on: string; ends_on: string };

/**
 * A trip that has a vehicle or an equipment occupied on its dates.
 */
export type Booking = {
    number: string;
    requester: string | null;
    starts_on: string;
    ends_on: string;
    /** The trip is over and it has not come back; it only warns. */
    is_overdue: boolean;
};

/**
 * What the item dialog needs: expense types with their rates in force, active vehicles and the trip length.
 */
export type RequisitionItemFormOptions = {
    expenseTypes: RequestableExpenseType[];
    vehicles: VehicleOption[];
    /** The vehicle chosen with the trip data, which a fuel item starts with. */
    vehicleId: number | null;
    trip: TripDates;
    tripDays: number;
};

/**
 * A decision on the requisition, in the order it happened.
 */
export type RequisitionApproval = {
    id: number;
    stage: string;
    decision: 'approved' | 'rejected' | 'returned' | 'confirmed' | 'registered';
    decision_label: string;
    approver: string | null;
    comments: string | null;
    decided_at: string;
};

/**
 * A sent requisition waiting for the signed-in user's decision.
 */
export type AuthorizationListItem = {
    id: number;
    number: string;
    is_deductible: boolean;
    requester: string | null;
    project: Pick<CodeOption, 'code' | 'name'> | null;
    service_description: string;
    starts_on: string;
    ends_on: string;
    submitted_at: string | null;
    stage: string | null;
    total: string;
};

export type InspectionResult = 'ok' | 'needs_attention' | 'not_applicable';

export type FuelLevel =
    | 'reserve'
    | 'quarter'
    | 'half'
    | 'three_quarters'
    | 'full';

/**
 * One of the points of the vehicle checklist, as the server sends it.
 */
export type VehicleInspectionItem = {
    id: number;
    check_point: string;
    result: InspectionResult;
    comment: string | null;
    has_photo: boolean;
};

/**
 * How something the vehicle carries was found on the trip.
 */
export type VehicleInspectionArticle = {
    id: number;
    name: string;
    /** How it was the last time someone looked at it: on this trip or, before that, in the inventory. */
    known_status: VehicleItemStatus;
    /** Null until it is checked before leaving. */
    departure_status: VehicleItemStatus | null;
    departure_comment: string | null;
    arrival_status: VehicleItemStatus | null;
    arrival_comment: string | null;
    /** "falta", "en mal estado al regresar"...; null when nothing is wrong. */
    problem: string | null;
    problem_comment: string | null;
};

/**
 * An inspection exists once the requester names who checks the vehicle; it is pending while inspected_at is null.
 */
export type VehicleInspectionDetail = {
    id: number;
    inspector_id: number;
    inspector: string | null;
    inspected_at: string | null;
    can_fill: boolean;
    can_reassign: boolean;
    /** The requester or the person responsible records the destination and how the vehicle came back. */
    can_record_arrival: boolean;
    /** Last odometer reading of the vehicle on its previous trip; null on its first one. */
    previous_km: number | null;
    departure_km: number | null;
    departure_fuel_level: FuelLevel | null;
    /** What the odometer read when it got to the destination and when it left to come back. */
    destination_arrival_km: number | null;
    destination_departure_km: number | null;
    /** Back where it left from. */
    arrival_km: number | null;
    arrival_fuel_level: FuelLevel | null;
    /** The damage it came back with; null when there is none or the arrival is not recorded yet. */
    arrival_damage: string | null;
    /** Each part of the trip and the whole of it; null until the two readings it needs are recorded. */
    outbound_km: number | null;
    local_km: number | null;
    return_km: number | null;
    distance_km: number | null;
    notes: string | null;
    attention_count: number;
    items: VehicleInspectionItem[];
    articles: VehicleInspectionArticle[];
    /** The photos of the vehicle, departure first, each moment in screen order and its damage photos last. */
    shots: VehicleInspectionShot[];
};

export type InspectionMoment = 'departure' | 'arrival';

/**
 * A photo of the vehicle taken when it left or came back: one of the required shots or a damage photo.
 */
export type VehicleInspectionShot = {
    id: number;
    moment: InspectionMoment;
    /** front, rear… or damage. */
    shot: string;
};

/**
 * A vehicle the trip uses and its inspection, null while nobody has checked it.
 */
export type RequisitionVehicleInspection = {
    vehicle: { id: number; model: string; plate_number: string | null };
    inspection: VehicleInspectionDetail | null;
};

export type VehicleInspectionOptions = {
    checkPoints: {
        value: string;
        label: string;
        group: string;
        /** Documents and equipment: the question is whether the vehicle carries them. */
        is_carried: boolean;
        /** False for what is now checked with the vehicle's inventory and only old inspections have. */
        is_asked: boolean;
    }[];
    results: { value: InspectionResult; label: string }[];
    /** The same results worded for documents and equipment: Sí, No, No aplica. */
    carriedResults: { value: InspectionResult; label: string }[];
    fuelLevels: { value: FuelLevel; label: string }[];
    /** The photos asked for when the vehicle leaves and when it comes back, in screen order. */
    shots: { value: string; label: string; hint: string }[];
    maxDamagePhotos: number;
    /** Active users the requester can make responsible; empty for whoever cannot assign. */
    inspectors: NamedOption[];
};

/**
 * A vehicle inspection the signed-in user still has to fill in.
 */
export type AssignedVehicleInspection = {
    id: number;
    requisition_id: number;
    number: string;
    service_description: string;
    starts_on: string;
    vehicle: { id: number; model: string; plate_number: string | null };
};

/**
 * A vehicle that should already be back and whose arrival is not recorded yet.
 */
export type PendingVehicleArrival = {
    id: number;
    requisition_id: number;
    number: string;
    service_description: string;
    ends_on: string;
    vehicle: { id: number; model: string; plate_number: string | null };
};
