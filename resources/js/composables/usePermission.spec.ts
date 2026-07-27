import { beforeEach, describe, expect, it, vi } from 'vitest';

const pageProps: { props: Record<string, unknown> } = { props: {} };

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => pageProps,
}));

const { usePermission } = await import('./usePermission');

const MODULES = [
    { id: 1, name: 'invoice' },
    { id: 2, name: 'dashboard' },
];

/** Bentuk snapshot session — dikirim backend setelah user login. */
function snapshotProps(isSuperAdmin: boolean, invoice: Record<string, unknown>) {
    return {
        auth: {
            user: null,
            permissions: {
                1: { name: 'invoice', extra: [], ...invoice },
                2: { name: 'dashboard', read: true, create: false, update: false, delete: false, extra: [] },
            },
            snapshot: { role: null, is_super_admin: isSuperAdmin, accessible_modules: [] },
        },
        modules: MODULES,
    };
}

/** Bentuk lama — kolom jsonb Role langsung. */
function roleProps(perms: Record<string, Array<number | string>>) {
    return {
        auth: { user: null, permissions: perms, snapshot: null },
        modules: MODULES,
    };
}

beforeEach(() => {
    pageProps.props = {};
});

describe('usePermission — bentuk snapshot', () => {
    it('membaca izin per modul dari snapshot', () => {
        pageProps.props = snapshotProps(false, {
            read: true,
            create: true,
            update: false,
            delete: false,
        });

        const { can } = usePermission();

        expect(can('read', 'invoice')).toBe(true);
        expect(can('create', 'invoice')).toBe(true);
        expect(can('update', 'invoice')).toBe(false);
        expect(can('delete', 'invoice')).toBe(false);
    });

    it('menerima ID modul selain nama', () => {
        pageProps.props = snapshotProps(false, { read: true, create: false, update: false, delete: false });

        expect(usePermission().can('read', 1)).toBe(true);
    });

    it('super-admin selalu diizinkan', () => {
        pageProps.props = snapshotProps(true, {
            read: false,
            create: false,
            update: false,
            delete: false,
        });

        const { can, isSuperAdmin } = usePermission();

        expect(isSuperAdmin.value).toBe(true);
        expect(can('delete', 'invoice')).toBe(true);
        expect(can('create', 'modul-yang-tidak-ada')).toBe(true);
    });

    it('modul tak dikenal ditolak', () => {
        pageProps.props = snapshotProps(false, { read: true, create: true, update: true, delete: true });

        expect(usePermission().can('read', 'modul-hantu')).toBe(false);
    });

    it('canExtra membaca daftar extra', () => {
        pageProps.props = snapshotProps(false, {
            read: true,
            create: false,
            update: false,
            delete: false,
            extra: ['export'],
        });

        const { canExtra } = usePermission();

        expect(canExtra('invoice', 'export')).toBe(true);
        expect(canExtra('invoice', 'approve')).toBe(false);
    });
});

describe('usePermission — bentuk jsonb Role (fallback)', () => {
    it('mencocokkan daftar module ID', () => {
        pageProps.props = roleProps({ read: [1], create: [], update: [], delete: [] });

        const { can } = usePermission();

        expect(can('read', 'invoice')).toBe(true);
        expect(can('create', 'invoice')).toBe(false);
    });

    it('wildcard memberi semua izin', () => {
        pageProps.props = roleProps({ read: ['*'], create: ['*'], update: ['*'], delete: ['*'] });

        const { can, isSuperAdmin } = usePermission();

        expect(isSuperAdmin.value).toBe(true);
        expect(can('delete', 'invoice')).toBe(true);
    });

    it('ID berupa string tetap cocok', () => {
        pageProps.props = roleProps({ read: ['1'], create: [], update: [], delete: [] });

        expect(usePermission().can('read', 'invoice')).toBe(true);
    });
});

describe('usePermission — tanpa data', () => {
    it('menolak semuanya bila permissions null', () => {
        pageProps.props = { auth: { user: null, permissions: null, snapshot: null }, modules: MODULES };

        const { can, canAny, isSuperAdmin } = usePermission();

        expect(isSuperAdmin.value).toBe(false);
        expect(can('read', 'invoice')).toBe(false);
        expect(canAny('read', ['invoice', 'dashboard'])).toBe(false);
    });
});
