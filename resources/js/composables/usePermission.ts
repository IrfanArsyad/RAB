import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type {
    AuthSnapshot,
    ModuleMap,
    ModulePermission,
    Permissions,
    RolePermissions,
    SnapshotPermissions,
} from '@/types';

type Action = 'read' | 'create' | 'update' | 'delete';

function asArray<T>(v: unknown): T[] {
    return Array.isArray(v) ? (v as T[]) : [];
}

/**
 * Backend mengirim `auth.permissions` dalam dua bentuk berbeda:
 *
 * - snapshot session (kondisi normal setelah login) — module ID → izin per aksi:
 *   `{ "1": { name: 'invoice', read: true, create: true, ... } }`
 * - fallback kolom jsonb Role (saat snapshot belum ada) — aksi → daftar module ID:
 *   `{ read: [1, 2], create: ['*'] }`
 *
 * Keduanya wajib dikenali; kalau hanya bentuk kedua yang ditangani, semua tombol
 * aksi ikut hilang begitu snapshot terbentuk.
 */
function isSnapshotShape(perms: Permissions): perms is SnapshotPermissions {
    return !Array.isArray((perms as RolePermissions).read);
}

export function usePermission() {
    const page = usePage();

    const permissions = computed<Permissions | null>(() => page.props.auth?.permissions ?? null);
    const snapshot = computed<AuthSnapshot | null>(() => page.props.auth?.snapshot ?? null);
    const modules = computed<ModuleMap[]>(() => asArray<ModuleMap>(page.props.modules));

    const isSuperAdmin = computed(() => {
        if (snapshot.value?.is_super_admin) return true;

        const perms = permissions.value;
        if (!perms || isSnapshotShape(perms)) return false;

        return asArray<number | string>(perms.read).includes('*');
    });

    function resolveId(module: number | string): number | null {
        if (typeof module === 'number') return module;
        const found = modules.value.find((m) => m.name === module);
        return found ? found.id : null;
    }

    /** Ambil entri snapshot berdasarkan nama modul atau ID-nya. */
    function entryFor(perms: SnapshotPermissions, module: number | string): ModulePermission | null {
        if (typeof module === 'string') {
            return Object.values(perms).find((e) => e?.name === module) ?? null;
        }
        return perms[String(module)] ?? null;
    }

    function can(action: Action, module: number | string): boolean {
        if (isSuperAdmin.value) return true;

        const perms = permissions.value;
        if (!perms) return false;

        if (isSnapshotShape(perms)) {
            return Boolean(entryFor(perms, module)?.[action]);
        }

        const list = asArray<number | string>(perms[action]);
        if (list.includes('*')) return true;

        const id = resolveId(module);
        if (id === null) return false;

        return list.map((v) => (typeof v === 'string' ? Number(v) : v)).includes(id);
    }

    /** Izin di luar CRUD (mis. "export", "approve") — hanya ada di snapshot. */
    function canExtra(moduleName: string, action: string): boolean {
        if (isSuperAdmin.value) return true;

        const perms = permissions.value;
        if (!perms || !isSnapshotShape(perms)) return false;

        return asArray<string>(entryFor(perms, moduleName)?.extra).includes(action);
    }

    function canAny(action: Action, mods: Array<number | string>): boolean {
        return asArray<number | string>(mods).some((m) => can(action, m));
    }

    return { can, canAny, canExtra, isSuperAdmin };
}
