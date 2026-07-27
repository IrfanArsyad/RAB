export interface Role {
    id: number;
    name: string;
    display_name: string;
    description: string | null;
    is_active: boolean;
}

export interface User {
    id: number;
    name: string;
    username: string | null;
    email: string;
    avatar: string | null;
    avatar_url: string | null;
    role_id: number | null;
    role: Role | null;
    status: 'active' | 'inactive' | 'banned';
    email_verified_at: string | null;
    last_login_at: string | null;
    created_at: string;
    updated_at: string;
}

export interface ModuleNode {
    id: number;
    name: string;
    label: string;
    icon: string | null;
    url: string | null;
    route_name: string | null;
    badge_source: string | null;
    external: boolean;
    children: ModuleNode[];
}

export interface MenuGroup {
    id: number;
    name: string;
    label: string;
    icon: string | null;
    modules: ModuleNode[];
}

/**
 * Bentuk mentah kolom jsonb Role: aksi → daftar module ID (atau `['*']`).
 * Dikirim backend hanya bila snapshot session belum ada.
 */
export interface RolePermissions {
    read: Array<number | string>;
    create: Array<number | string>;
    update: Array<number | string>;
    delete: Array<number | string>;
}

/** Satu baris snapshot izin: sudah diratakan jadi boolean per aksi. */
export interface ModulePermission {
    name: string;
    read: boolean;
    create: boolean;
    update: boolean;
    delete: boolean;
    extra: string[];
}

/**
 * Bentuk yang dipakai UserSessionService: module ID → izin per aksi.
 * Ini yang normal diterima frontend setelah user login.
 */
export type SnapshotPermissions = Record<string, ModulePermission>;

/** Backend bisa mengirim salah satu dari dua bentuk di atas. */
export type Permissions = RolePermissions | SnapshotPermissions;

export interface AuthSnapshot {
    role: {
        id: number;
        name: string;
        display_name: string;
        is_super_admin: boolean;
    } | null;
    is_super_admin: boolean;
    accessible_modules: ModuleMap[];
}

export interface ModuleMap {
    id: number;
    name: string;
}

export interface FlashMessages {
    success: string | null;
    error: string | null;
    warning: string | null;
    info: string | null;
}

export interface AppConfig {
    name: string;
    locale: string;
    fallback_locale: string;
}

export interface PageProps<T extends Record<string, unknown> = Record<string, unknown>> {
    auth: {
        user: User | null;
        permissions: Permissions | null;
        snapshot: AuthSnapshot | null;
    };
    menu: MenuGroup[];
    modules: ModuleMap[];
    flash: FlashMessages;
    app: AppConfig;
    // eslint-disable-next-line @typescript-eslint/no-explicit-any
    ziggy: any;
    errors: Record<string, string>;
    props: T;
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface PaginationMeta {
    current_page: number;
    from: number | null;
    last_page: number;
    links: PaginationLink[];
    path: string;
    per_page: number;
    to: number | null;
    total: number;
}

export interface Paginated<T> {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: PaginationMeta;
}

declare global {
    // eslint-disable-next-line @typescript-eslint/no-explicit-any
    const route: any;
    interface Window {
        // eslint-disable-next-line @typescript-eslint/no-explicit-any
        route: any;
    }
}
