<script setup lang="ts">
import { computed, provide } from 'vue';
import { useI18n } from 'vue-i18n';
import { FolderPlus, ListPlus, Table2 } from 'lucide-vue-next';
import { Button } from '@/components/ui/Button';
import { EmptyState } from '@/components/ui/EmptyState';
import InvoiceRow from './InvoiceRow.vue';
import { InvoiceTreeKey, type InvoiceTreeApi } from '../composables/useInvoiceTree';
import { formatMoney } from '../format';

/**
 * Tabel rincian yang bisa langsung diketik. Struktur & aksinya dipegang
 * `useInvoiceTree` milik halaman induk, di-provide ke seluruh baris supaya
 * rekursi tidak perlu meneruskan event berlapis-lapis.
 */
const props = defineProps<{
    tree: InvoiceTreeApi;
    units: string[];
    error?: string;
}>();

provide(InvoiceTreeKey, props.tree);

const { t } = useI18n();

const unitListId = 'invoice-unit-suggestions';
const isEmpty = computed(() => props.tree.nodes.value.length === 0);
</script>

<template>
    <div class="inv-builder overflow-hidden rounded-xl border border-[var(--border-subtle)] bg-[var(--surface-raised)] shadow-[var(--shadow-xs)]">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--border-subtle)] px-4 py-3">
            <div>
                <h2 class="text-sm font-semibold text-[var(--text-strong)]">{{ t('invoices.builderTitle') }}</h2>
                <p class="text-xs text-[var(--text-muted)]">
                    {{ t('invoices.builderSummary', { count: tree.count.value, amount: formatMoney(tree.subtotal.value) }) }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button variant="outline" size="sm" @click="tree.addRoot('item')">
                    <ListPlus class="h-4 w-4" /> {{ t('invoices.addLooseItem') }}
                </Button>
                <Button size="sm" @click="tree.addRoot('category')">
                    <FolderPlus class="h-4 w-4" /> {{ t('invoices.addCategory') }}
                </Button>
            </div>
        </div>

        <p v-if="error" class="border-b border-[var(--status-danger-border)] bg-[var(--status-danger-bg)] px-4 py-2 text-xs text-[var(--status-danger-fg)]">
            {{ error }}
        </p>

        <div v-if="isEmpty" class="p-6">
            <EmptyState
                :icon="Table2"
                :title="t('invoices.builderEmpty')"
                :description="t('invoices.builderEmptyDescription')"
            />
        </div>

        <div v-else class="overflow-x-auto">
            <table class="inv-table">
                <thead>
                    <tr>
                        <th class="inv-col-no">{{ t('invoices.colNo') }}</th>
                        <th class="inv-col-label">{{ t('invoices.colLabel') }}</th>
                        <th class="inv-col-vol">{{ t('invoices.colVolume') }}</th>
                        <th class="inv-col-unit">{{ t('invoices.colUnit') }}</th>
                        <th class="inv-col-price">{{ t('invoices.colPrice') }}</th>
                        <th class="inv-col-amount">{{ t('invoices.colAmount') }}</th>
                        <th class="inv-col-actions"><span class="sr-only">{{ t('common.actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    <InvoiceRow
                        v-for="(node, index) in tree.nodes.value"
                        :key="node.uid"
                        :node="node"
                        :siblings="tree.nodes.value"
                        :index="index"
                        :depth="0"
                        :unit-list-id="unitListId"
                    />
                </tbody>
            </table>
        </div>

        <datalist :id="unitListId">
            <option v-for="unit in units" :key="unit" :value="unit" />
        </datalist>
    </div>
</template>
