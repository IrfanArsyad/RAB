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
import ItemModal from './components/item-modal.vue';
import { useMasterIndex } from '../composables/useMasterIndex';
import { formatMoney } from '../format';
import type { CategoryOption, ItemRow, SelectOption, UnitOption } from '../types';

const props = defineProps<{
    data: Paginated<ItemRow>;
    filters: {
        search: string | null;
        sort: string | null;
        direction: 'asc' | 'desc';
        type: string | null;
        item_category_id: number | null;
    };
    itemTypes: SelectOption[];
    categories: CategoryOption[];
    units: UnitOption[];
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

const typeFilter = ref<string | null>(props.filters.type);
const categoryFilter = ref<number | null>(props.filters.item_category_id);

watch([typeFilter, categoryFilter], () => {
    router.get(
        '/master/items',
        {
            type: typeFilter.value ?? undefined,
            item_category_id: categoryFilter.value ?? undefined,
            search: state.search || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true, only: ['data', 'filters'] },
    );
});

const { modalOpen, editing, openCreate, openEdit, remove } = useMasterIndex<ItemRow>('/master/items');

const columns = computed<Column[]>(() => [
    { key: 'code', label: t('master.code'), sortable: true },
    { key: 'name', label: t('master.name'), sortable: true },
    { key: 'category', label: t('master.category') },
    { key: 'unit', label: t('master.unit'), align: 'center' },
    { key: 'base_price', label: t('master.basePrice'), sortable: true, align: 'right' },
    { key: 'is_active', label: t('master.status'), align: 'center' },
]);

const typeOptions = computed(() => [
    { label: t('master.allTypes'), value: '' },
    ...props.itemTypes.map((option) => ({ label: option.label, value: option.value })),
]);

const categoryOptions = computed(() => [
    { label: t('master.allCategories'), value: '' },
    ...props.categories.map((category) => ({ label: category.name, value: String(category.id) })),
]);

const typeLabel = (value: string): string =>
    props.itemTypes.find((option) => option.value === value)?.label ?? value;

const activeFilterCount = computed(() => (typeFilter.value ? 1 : 0) + (categoryFilter.value ? 1 : 0));

function resetFilters(): void {
    state.search = '';
    typeFilter.value = null;
    categoryFilter.value = null;
}
</script>

<template>
    <Head :title="t('master.items.title')" />
    <AppLayout>
        <div class="space-y-5">
            <PageHeader
                :title="t('master.items.title')"
                :description="t('master.items.description')"
                :breadcrumbs="[{ label: t('master.breadcrumb') }, { label: t('master.items.title') }]"
            >
                <template #actions>
                    <Button v-if="can('create', 'master-item')" @click="openCreate">
                        <Plus class="h-4 w-4" /> {{ t('master.items.create') }}
                    </Button>
                </template>
            </PageHeader>

            <FilterBar
                v-model:search="state.search"
                :placeholder="t('master.items.searchPlaceholder')"
                scope="master-items"
                :state="state"
                :filters-count="activeFilterCount"
                @reset="resetFilters"
            >
                <div class="w-44">
                    <Select
                        :model-value="typeFilter ?? ''"
                        :options="typeOptions"
                        @update:model-value="(v) => (typeFilter = (v as string) || null)"
                    />
                </div>
                <div class="w-56">
                    <Select
                        :model-value="categoryFilter ? String(categoryFilter) : ''"
                        :options="categoryOptions"
                        searchable
                        @update:model-value="(v) => (categoryFilter = v ? Number(v) : null)"
                    />
                </div>
            </FilterBar>

            <DataTable
                :data="data"
                :columns="columns"
                :sort="state.sort"
                :direction="state.direction"
                :only="['data']"
                :has-active-filter="!!state.search || activeFilterCount > 0"
                :empty-title="t('master.items.empty')"
                :empty-description="t('master.items.emptyDescription')"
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
                <template #cell-category="{ row }">
                    <span>{{ row.category?.name ?? t('master.noCategory') }}</span>
                </template>
                <template #cell-unit="{ row }">
                    <span class="font-mono text-xs">{{ row.unit?.code ?? '—' }}</span>
                </template>
                <template #cell-base_price="{ row }">
                    <span class="font-medium tabular-nums">{{ formatMoney(row.base_price) }}</span>
                </template>
                <template #cell-is_active="{ value }">
                    <Badge :variant="value ? 'success' : 'muted'">
                        {{ value ? t('common.active') : t('common.inactive') }}
                    </Badge>
                </template>

                <template #actions="{ row }">
                    <div class="flex justify-end gap-1">
                        <Button
                            v-if="can('update', 'master-item')"
                            variant="ghost"
                            size="icon-xs"
                            :aria-label="t('common.edit')"
                            @click="openEdit(row)"
                        >
                            <Pencil class="h-3.5 w-3.5" />
                        </Button>
                        <Button
                            v-if="can('delete', 'master-item')"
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

        <ItemModal
            v-model="modalOpen"
            :item="editing"
            :item-types="itemTypes"
            :categories="categories"
            :units="units"
            :next-code="nextCode"
        />
    </AppLayout>
</template>
