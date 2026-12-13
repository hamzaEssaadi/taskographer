export type EmployeeProfile = {
    id: number;
    user_id: number;
    full_name: string;
    phone: string;
    job_title: string;
    type: 'supervisor' | 'field_worker';
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type AuthUser = {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: AuthUser | null;
    employee: EmployeeProfile | null;
};
