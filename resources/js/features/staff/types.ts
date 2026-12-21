export type StaffRole = 'system_admin' | 'office_admin' | 'staff';

export type StaffAccount = {
    id: number;
    name: string;
    username: string;
    email: string | null;
    role: StaffRole;
    office_id: number | null;
    section_id: number | null;
    is_active: boolean;
    is_locked: boolean;
    locked_until: string | null;
    last_login_at: string | null;
    must_change_password: boolean;
};

export type OfficeChoice = {
    id: number;
    name: string;
    code: string;
    sections: { id: number; name: string }[];
};

export const staffRoleLabel: Record<StaffRole, string> = {
    system_admin: 'System Admin',
    office_admin: 'Office Admin',
    staff: 'Staff',
};
