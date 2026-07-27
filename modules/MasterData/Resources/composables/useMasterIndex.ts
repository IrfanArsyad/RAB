import { ref, type Ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { useConfirm } from '@/composables/useConfirm';

export interface MasterRow {
    id: number;
    name: string;
}

/**
 * Kelakuan yang sama di kelima halaman master data: satu modal dipakai untuk
 * tambah maupun ubah (null = tambah), dan hapus selalu lewat konfirmasi.
 */
export function useMasterIndex<T extends MasterRow>(endpoint: string) {
    const { t } = useI18n();
    const { confirm } = useConfirm();

    const modalOpen = ref(false);
    const editing = ref(null) as Ref<T | null>;

    function openCreate(): void {
        editing.value = null;
        modalOpen.value = true;
    }

    function openEdit(row: T): void {
        editing.value = row;
        modalOpen.value = true;
    }

    async function remove(row: T): Promise<void> {
        const ok = await confirm({
            title: t('master.deleteTitle'),
            message: t('master.deleteConfirm', { name: row.name }),
            variant: 'destructive',
            confirmLabel: t('common.delete'),
        });
        if (!ok) return;

        router.delete(`${endpoint}/${row.id}`, { preserveScroll: true });
    }

    return { modalOpen, editing, openCreate, openEdit, remove };
}
