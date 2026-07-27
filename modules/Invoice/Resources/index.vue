<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Eye, FileText, Pencil, Plus, Printer, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppLayout from '@/layouts/AppLayout.vue';
import PageHeader from '@/components/shared/PageHeader.vue';
import FilterBar from '@/components/shared/FilterBar.vue';
import { Button } from '@/components/ui/Button';
import { DataTable, type Column } from '@/components/ui/DataTable';
import { useDataTable } from '@/composables/useDataTable';
import { useConfirm } from '@/composables/useConfirm';
import { usePermission } from '@/composables/usePermission';
import type { Paginated } from '@/types';
import { formatDate, formatMoney } from './format';
import type { InvoiceRow } from './types';

const props = defineProps<{
    data: Paginated<InvoiceRow>;
    filters: { search: string | null; sort: string | null; direction: 'asc' | 'desc' };
}>();

const { t } = useI18n();

const { state, sortBy } = useDataTable({
    initial: {
        search: props.filters.search ?? '',
        sort: props.filters.sort,
        direction: props.filters.direction,
    },
    only: ['data'],
});

const { can } = usePermission();
const { confirm } = useConfirm();

const columns = computed<Column[]>(() => [
    { key: 'code', label: t('invoices.columnCode'), sortable: true },
    { key: 'title', label: t('invoices.columnTitle'), sortable: true },
    { key: 'client_name', label: t('invoices.columnClient'), sortable: true },
    { key: 'issue_date', label: t('invoices.columnDate'), sortable: true },
    { key: 'total', label: t('invoices.columnTotal'), sortable: true, align: 'right' },
]);

async function hapus(row: InvoiceRow): Promise<void> {
    const ok = await confirm({
        title: t('invoices.deleteTitle'),
        message: t('invoices.deleteConfirm', { code: row.code }),
        variant: 'destructive',
        confirmLabel: t('common.delete'),
    });
    if (!ok) return;
    router.delete(`/invoices/${row.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('invoices.title')" />
    <AppLayout>
        <div class="space-y-5">
            <PageHeader
                :title="t('invoices.title')"
                :description="t('invoices.description')"
                :breadcrumbs="[{ label: t('invoices.title') }]"
            >
                <template #actions>
                    <Button v-if="can('create', 'invoice')" as="link" href="/invoices/create">
                        <Plus class="h-4 w-4" /> {{ t('invoices.create') }}
                    </Button>
                </template>
            </PageHeader>

            <FilterBar
                v-model:search="state.search"
                :placeholder="t('invoices.searchPlaceholder')"
                scope="invoices"
                :state="state"
                @reset="state.search = ''"
            />

            <DataTable
                :data="data"
                :columns="columns"
                :sort="state.sort"
                :direction="state.direction"
                :only="['data']"
                :has-active-filter="!!state.search"
                :empty-title="t('invoices.empty')"
                :empty-description="t('invoices.emptyDescription')"
                @sort="sortBy"
            >
                <template #cell-code="{ row }">
                    <span class="font-mono text-sm font-medium">{{ row.code }}</span>
                </template>
                <template #cell-title="{ row }">
                    <div class="flex items-center gap-2">
                        <FileText class="h-3.5 w-3.5 shrink-0 text-[var(--text-muted)]" />
                        <span class="line-clamp-1">{{ row.title }}</span>
                    </div>
                </template>
                <template #cell-client_name="{ value }">
                    <span>{{ value || '-' }}</span>
                </template>
                <template #cell-issue_date="{ value }">
                    <span class="whitespace-nowrap">{{ formatDate(value as string) }}</span>
                </template>
                <template #cell-total="{ value }">
                    <span class="font-medium tabular-nums">{{ formatMoney(value as number) }}</span>
                </template>

                <template #actions="{ row }">
                    <div class="flex justify-end gap-1">
                        <Button
                            as="link"
                            :href="`/invoices/${row.id}`"
                            variant="ghost"
                            size="icon-xs"
                            :aria-label="t('invoices.actionView')"
                        >
                            <Eye class="h-3.5 w-3.5" />
                        </Button>
                        <Button
                            as="a"
                            :href="`/invoices/${row.id}/print`"
                            variant="ghost"
                            size="icon-xs"
                            :aria-label="t('invoices.actionPrint')"
                        >
                            <Printer class="h-3.5 w-3.5" />
                        </Button>
                        <Button
                            v-if="can('update', 'invoice')"
                            as="link"
                            :href="`/invoices/${row.id}/edit`"
                            variant="ghost"
                            size="icon-xs"
                            :aria-label="t('common.edit')"
                        >
                            <Pencil class="h-3.5 w-3.5" />
                        </Button>
                        <Button
                            v-if="can('delete', 'invoice')"
                            variant="ghost"
                            size="icon-xs"
                            class="text-[var(--status-danger-fg)] hover:bg-[var(--status-danger-bg)]"
                            :aria-label="t('common.delete')"
                            @click="hapus(row)"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                        </Button>
                    </div>
                </template>
            </DataTable>
        </div>
    </AppLayout>
</template>
