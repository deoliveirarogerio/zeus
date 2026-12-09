import type { LucideIcon } from 'lucide-vue-next';

export type UserRole = 'admin' | 'editor' | 'commercial';

export type AdminModule = 'slides' | 'products' | 'quotes' | 'blog' | 'downloads' | 'pages' | 'settings' | 'users';

export interface User {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    role_label: string;
}

export interface Auth {
    user: User | null;
    modules: AdminModule[];
}

export interface Flash {
    success: string | null;
    error: string | null;
}

export interface BreadcrumbItem {
    title: string;
    href?: string;
}

export interface NavItem {
    title: string;
    routeName: string;
    icon: LucideIcon;
    module?: AdminModule;
}

export interface Option {
    value: string;
    label: string;
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginated<T> {
    data: T[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
}

export interface SharedData {
    name: string;
    auth: Auth;
    flash: Flash;
    ziggy: {
        location: string;
        url: string;
        port: null | number;
        defaults: Record<string, unknown>;
        routes: Record<string, string>;
    };
    [key: string]: unknown;
}
