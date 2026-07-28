<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppLayout from '@/layouts/AppLayout.vue';
import PageHeader from '@/components/shared/PageHeader.vue';
import FilterBar from '@/components/shared/FilterBar.vue';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { DataTable, type Column } from '@/components/ui/DataTable';
import { useDataTable } from '@/composables/useDataTable';
import { usePermission } from '@/composables/usePermission';
import type { Paginated } from '@/types';
import CustomerModal from './components/customer-modal.vue';
import { useMasterIndex } from '../composables/useMasterIndex';
import type { CustomerRow, SelectOption } from '../types';

const props = defineProps<{
    data: Paginated<CustomerRow>;
    filters: { search: string | null; sort: string | null; direction: 'asc' | 'desc' };
    partyTypes: SelectOption[];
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

const { modalOpen, editing, openCreate, openEdit, remove } = useMasterIndex<CustomerRow>('/master/customers');

const columns = computed<Column[]>(() => [
    { key: 'code', label: t('master.code'), sortable: true },
    { key: 'name', label: t('master.name'), sortable: true },
    { key: 'contact_person', label: t('master.contactPerson') },
    { key: 'phone', label: t('master.phone') },
    { key: 'city', label: t('master.city'), sortable: true },
    { key: 'is_active', label: t('master.status'), align: 'center' },
]);

const typeLabel = (value: string): string =>
    props.partyTypes.find((option) => option.value === value)?.label ?? value;
</script>

<template>
    <Head :title="t('master.customers.title')" />
    <AppLayout>
        <div class="space-y-5">
            <PageHeader
                :title="t('master.customers.title')"
                :description="t('master.customers.description')"
                :breadcrumbs="[{ label: t('master.breadcrumb') }, { label: t('master.customers.title') }]"
            >
                <template #actions>
                    <Button v-if="can('create', 'master-customer')" @click="openCreate">
                        <Plus class="h-4 w-4" /> {{ t('master.customers.create') }}
                    </Button>
                </template>
            </PageHeader>

            <FilterBar
                v-model:search="state.search"
                :placeholder="t('master.customers.searchPlaceholder')"
                scope="master-customers"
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
                :empty-title="t('master.customers.empty')"
                :empty-description="t('master.customers.emptyDescription')"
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
                            v-if="can('update', 'master-customer')"
                            variant="ghost"
                            size="icon-xs"
                            :aria-label="t('common.edit')"
                            @click="openEdit(row)"
                        >
                            <Pencil class="h-3.5 w-3.5" />
                        </Button>
                        <Button
                            v-if="can('delete', 'master-customer')"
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

        <CustomerModal v-model="modalOpen" :customer="editing" :party-types="partyTypes" :next-code="nextCode" />
    </AppLayout>
</template>
