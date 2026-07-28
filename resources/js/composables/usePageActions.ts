import { onBeforeUnmount, ref, type Component } from 'vue';

/**
 * Aksi opsional per-halaman yang dirender Topbar sebagai dropdown, hanya
 * muncul kalau halaman aktif memanggil `setPageActions()`. Dipakai untuk
 * kasus seperti Invoice: Cetak/Ubah/Hapus di navbar global tanpa membuat
 * Topbar tahu apa-apa soal Invoice.
 */
export interface PageAction {
    label: string;
    icon: Component;
    href?: string;
    onClick?: () => void;
    variant?: 'default' | 'destructive';
}

const pageActions = ref<PageAction[]>([]);

export function usePageActions() {
    return { pageActions };
}

/** Panggil di dalam `<script setup>` halaman — otomatis dibersihkan saat halaman ditinggalkan. */
export function setPageActions(actions: PageAction[]): void {
    pageActions.value = actions;
    onBeforeUnmount(() => {
        pageActions.value = [];
    });
}
