import type { UserOption } from './catalogs';
import type { Booking } from './requisitions';

export type EquipmentStatus = 'available' | 'out' | 'unavailable';

export type EquipmentCondition = 'good' | 'fair' | 'poor' | 'missing';

export type EquipmentOption = { value: string; label: string };

export type EquipmentConditionOption = {
    value: EquipmentCondition;
    label: string;
};

export type EquipmentFormOptions = {
    businessUnits: UserOption[];
    places: EquipmentOption[];
    conditions: EquipmentConditionOption[];
};

export type EquipmentListItem = {
    id: number;
    name: string;
    description: string;
    serial_number: string | null;
    brand: string | null;
    model: string | null;
    business_unit_id: number;
    items_count: number;
    city: string | null;
    place: string;
    condition: EquipmentCondition;
    condition_label: string;
    status: EquipmentStatus;
    status_label: string;
    /** Who has it out; null when it is not out. */
    holder: string | null;
    bookings: Booking[];
};

/**
 * An equipment that has to be handed out or received, with the trip that asked for it.
 */
export type EquipmentMovement = {
    id: number;
    equipment: string;
    description: string;
    requisition_id: number;
    number: string;
    requester: string | null;
    starts_on: string;
    ends_on: string;
};

export type EquipmentDetail = {
    id: number;
    name: string;
    description: string;
    serial_number: string | null;
    brand: string | null;
    model: string | null;
    business_unit_id: number;
    case_business_unit_id: number | null;
    supplier: string | null;
    comments: string | null;
    is_active: boolean;
    city: string | null;
    case_city: string | null;
    place: string;
    place_label: string;
    condition: EquipmentCondition;
    condition_label: string;
    purchased_on: string | null;
    has_calibration: boolean;
    status: EquipmentStatus;
    status_label: string;
    /** It can no longer be deleted. */
    has_history: boolean;
    reviewed_at: string | null;
    trip: {
        requisition_id: number;
        number: string;
        requester: string | null;
        project: string | null;
        ends_on: string;
    } | null;
};

export type EquipmentArticle = {
    id: number;
    name: string;
    serial_number: string | null;
    brand: string | null;
    model: string | null;
    business_unit_id: number;
    comments: string | null;
    city: string | null;
    place: string;
    place_label: string;
    condition: EquipmentCondition;
    condition_label: string;
};

export type EquipmentTrip = {
    id: number;
    requisition_id: number;
    number: string | null;
    requester: string | null;
    project: string | null;
    handed_out_at: string;
    returned_at: string | null;
    return_condition: EquipmentCondition | null;
    return_condition_label: string | null;
    return_notes: string | null;
};

/**
 * Something that happened to an equipment or to one of its articles.
 */
/**
 * What a history can be narrowed to: "equipment" for the equipment itself, or the id of one of its articles.
 */
export type HistorySubject = { value: string; label: string };

export type EquipmentHistoryEvent = {
    id: number;
    type_label: string;
    /** Null when it is about the equipment itself. */
    item_id: number | null;
    item_name: string | null;
    changes: { field: string; from: string | null; to: string | null }[];
    reason: string | null;
    user: string | null;
    created_at: string;
    trip: {
        requisition_id: number;
        number: string;
        requester: string | null;
    } | null;
};

/**
 * An equipment or an article that is broken or lost.
 */
export type EquipmentToReplace = {
    equipment_id: number;
    equipment: string;
    /** Null when it is the equipment itself. */
    item: {
        id: number;
        name: string;
        serial_number: string | null;
    } | null;
    condition: EquipmentCondition;
    condition_label: string;
    report: { user: string | null; on: string; reason: string | null } | null;
    /** Null when it has never left. */
    last_trip: {
        requisition_id: number;
        number: string;
        requester: string | null;
        was_received: boolean | null;
    } | null;
};

/**
 * An equipment that should already be back.
 */
export type OverdueEquipment = {
    id: number;
    equipment: string;
    requisition_id: number;
    number: string;
    requester: string | null;
    ends_on: string;
};

/**
 * An equipment out on a trip whose requester has not confirmed it, or says something was not given to them.
 */
export type UnconfirmedEquipment = OverdueEquipment & {
    handed_out_by: string | null;
    handed_out_at: string;
    is_confirmed: boolean;
    notes: string | null;
    not_received: string[];
};

/**
 * An equipment nobody has looked for in a while.
 */
export type EquipmentToReview = {
    id: number;
    name: string;
    city: string | null;
    place: string;
    reviewed_at: string | null;
};

export type PendingEquipmentCounts = {
    toReplace: number;
    overdue: number;
    unconfirmed: number;
    toReview: number;
};

/**
 * An equipment the signed-in user took and has not confirmed.
 */
export type EquipmentToConfirm = {
    id: number;
    equipment: string;
    requisition_id: number;
    number: string;
};

/**
 * An equipment a requisition asks for, from the request until it comes back.
 */
export type RequisitionEquipmentLoan = {
    id: number;
    equipment: {
        id: number;
        name: string;
        description: string;
        serial_number: string | null;
        city: string | null;
        place: string | null;
        condition: EquipmentCondition;
        /** Nobody has it out and it can be used. */
        is_available: boolean;
    };
    status: 'requested' | 'out' | 'returned';
    status_label: string;
    handed_out_at: string | null;
    handed_out_by: string | null;
    departure_condition: EquipmentCondition | null;
    departure_condition_label: string | null;
    /** When whoever took it said what they were given. */
    confirmed_at: string | null;
    confirmation_notes: string | null;
    returned_at: string | null;
    received_by: string | null;
    return_condition: EquipmentCondition | null;
    return_condition_label: string | null;
    return_notes: string | null;
    can_hand_out: boolean;
    can_confirm: boolean;
    can_receive: boolean;
    /** The articles it can leave with; empty once it left. */
    catalog_items: {
        id: number;
        name: string;
        serial_number: string | null;
        city: string | null;
        place: string;
        condition: EquipmentCondition;
    }[];
    /** The articles that left with it. */
    items: {
        id: number;
        name: string;
        serial_number: string | null;
        condition_out: EquipmentCondition;
        condition_out_label: string;
        /** Whether whoever took it says they were given it; null until they confirm. */
        was_received: boolean | null;
        condition_in: EquipmentCondition | null;
        condition_in_label: string | null;
        comment: string | null;
    }[];
};

/**
 * An equipment the requester can choose, with the other trips that have it occupied.
 */
export type RequisitionEquipmentOption = {
    id: number;
    name: string;
    description: string;
    serial_number: string | null;
    city: string | null;
    bookings: Booking[];
};

/**
 * Whether a vehicle has one of its articles and, when it does, how it is.
 */
export type VehicleItemStatus = 'good' | 'fair' | 'poor' | 'missing';

/**
 * One piece of what a vehicle carries.
 */
export type VehicleArticle = {
    id: number;
    /** The pieces of an article share its name. */
    name: string;
    /** Which piece it is; null when it is the only one. */
    number: number | null;
    serial_number: string | null;
    comments: string | null;
    status: VehicleItemStatus;
};
