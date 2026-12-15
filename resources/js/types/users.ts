export type RoleOption = {
    value: string;
    label: string;
    description: string;
};

/**
 * Invitation of a user who has not chosen a password yet.
 */
export type UserInvitationStatus = {
    sent_at: string | null;
    is_expired: boolean;
};

export type UserListItem = {
    id: number;
    name: string;
    email: string;
    role: string | null;
    requisitions_count: number;
    approvals_count: number;
    /** Authorized, with or without the deposit, and not closed yet. */
    unsettled_requisitions_count: number;
    /** They already chose their password. */
    is_active: boolean;
    /** The administrator took away their access. */
    is_deactivated: boolean;
    invitation: UserInvitationStatus | null;
    has_history: boolean;
};
