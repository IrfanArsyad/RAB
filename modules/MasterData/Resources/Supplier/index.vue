<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import AppLayout from '@/layouts/AppLayout.vue';
import PageHeader from '@/components/shared/PageHeader.vue';
import FilterBar from '@/components/shared/FilterBar.vue';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { DataTable, type Column } from '@/components/ui/DataTable';
import { Select } from '@/components/ui/Select';
import { useDataTable } from '@/composables/useDataTable';
import { usePermission } from '@/composables/usePermission';
import type { Paginated } from '@/types';
import SupplierModal from './components/supplier-modal.vue';
import { useMasterIndex } from '../composables/useMasterIndex';
import type { SelectOption, SupplierRow } from '../types';

const props = defineProps<{
    data: Paginated<SupplierRow>;
    filters: { search: string | null; sort: string | null; direction: 'asc' | 'desc'; type: string | null };
    supplierTypes: SelectOption[];
    nextCode: string;
}>();

const { t } = useI18n();
const { can } = usePermission();

const { state, sortBy } = useDataTable({
    initial: {
        search: props.filters.search ?? '',
        sort: props.filters.sort,
        direction: props.filters.direction,
    },
    only: ['data'],
});

// Filter jenis dikirim sebagai query terpisah supaya bisa dibagikan lewat URL.
const typeFilter = ref<string | null>(props.filters.type);

watch(typeFilter, (value) => {
    router.get(
        '/master/suppliers',
        { type: value ?? undefined, search: state.search || undefined },
        { preserveState: true, preserveScroll: true, replace: true, only: ['data', 'filters'] },
    );
});

const { modalOpen, editing, openCreate, openEdit, remove } = useMasterIndex<SupplierRow>('/master/suppliers');

const columns = computed<Column[]>(() => [
    { key: 'code', label: t('master.code'), sortable: true },
    { key: 'name', label: t('master.name'), sortable: true },
    { key: 'contact_person', label: t('master.contactPerson') },
    { key: 'phone', label: t('master.phone') },
    { key: 'city', label: t('master.city'), sortable: true },
    { key: 'is_active', label: t('master.status'), align: 'center' },
]);

const typeOptions = computed(() => [
    { label: t('master.allTypes'), value: '' },
    ...props.supplierTypes.map((option) => ({ label: option.label, value: option.value })),
]);

const typeLabel = (value: string): string =>
    props.supplierTypes.find((option) => option.value === value)?.label ?? value;
</script>

<template>
    <Head :title="t('master.suppliers.title')" />
    <AppLayout>
        <div class="space-y-5">
            <PageHeader
                :title="t('master.suppliers.title')"
                :description="t('master.suppliers.description')"
                :breadcrumbs="[{ label: t('master.breadcrumb') }, { label: t('master.suppliers.title') }]"
            >
                <template #actions>
                    <Button v-if="can('create', 'master-supplier')" @click="openCreate">
                        <Plus class="h-4 w-4" /> {{ t('master.suppliers.create') }}
                    </Button>
                </template>
            </PageHeader>

            <FilterBar
                v-model:search="state.search"
                :placeholder="t('master.suppliers.searchPlaceholder')"
                scope="master-suppliers"
                :state="state"
                :filters-count="typeFilter ? 1 : 0"
                @reset="
                    state.search = '';
                    typeFilter = null;
                "
            >
                <div class="w-48">
                    <Select
                        :model-value="typeFilter ?? ''"
                        :options="typeOptions"
                        @update:model-value="(v) => (typeFilter = (v as string) || null)"
                    />
                </div>
            </FilterBar>

            <DataTable
                :data="data"
                :columns="columns"
                :sort="state.sort"
                :direction="state.direction"
                :only="['data']"
                :has-active-filter="!!state.search || !!typeFilter"
                :empty-title="t('master.suppliers.empty')"
                :empty-description="t('master.suppliers.emptyDescription')"
                @sort="sortBy"
            >
                <template #cell-code="{ row }">
                    <span class="font-mono text-sm font-medium">{{ row.code }}</span>
                </template>
                <template #cell-name="{ row }">
                    <div class="flex flex-col">
                        <span class="font-medium">{{ row.name }}</span>
                        <span class="text-xs text-[var(--text-muted)]">{{ typeLabel(row.type) }}</span>
                    </div>
                </template>
                <template #cell-contact_person="{ value }">
                    <span>{{ value || '—' }}</span>
                </template>
                <template #cell-phone="{ value }">
                    <span class="tabular-nums">{{ value || '—' }}</span>
                </template>
                <template #cell-city="{ value }">
                    <span>{{ value || '—' }}</span>
                </template>
                <template #cell-is_active="{ value }">
                    <Badge :variant="value ? 'success' : 'muted'">
                        {{ value ? t('common.active') : t('common.inactive') }}
                    </Badge>
                </template>

                <template #actions="{ row }">
                    <div class="flex justify-end gap-1">
                        <Button
                            v-if="can('update', 'master-supplier')"
                            variant="ghost"
                            size="icon-xs"
                            :aria-label="t('common.edit')"
                            @click="openEdit(row)"
                        >
                            <Pencil class="h-3.5 w-3.5" />
                        </Button>
                        <Button
                            v-if="can('delete', 'master-supplier')"
                            variant="ghost"
                            size="icon-xs"
                            class="text-[var(--status-danger-fg)] hover:bg-[var(--status-danger-bg)]"
                            :aria-label="t('common.delete')"
                            @click="remove(row)"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                        </Button>
                    </div>
                </template>
            </DataTable>
        </div>

        <SupplierModal v-model="modalOpen" :supplier="editing" :supplier-types="supplierTypes" :next-code="nextCode" />
    </AppLayout>
</template>
