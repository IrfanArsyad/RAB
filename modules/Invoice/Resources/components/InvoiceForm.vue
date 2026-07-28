<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import { router } from '@inertiajs/vue3';
import { Save, Sparkles, X } from 'lucide-vue-next';
import { Button } from '@/components/ui/Button';
import { Card, CardContent } from '@/components/ui/Card';
import { DatePicker } from '@/components/ui/DatePicker';
import { FormField } from '@/components/ui/FormField';
import { Input } from '@/components/ui/Input';
import { Textarea } from '@/components/ui/Textarea';
import { useAppForm } from '@/composables/useAppForm';
import InvoiceBuilder from './InvoiceBuilder.vue';
import InvoiceSummary from './InvoiceSummary.vue';
import { useInvoiceTree } from '../composables/useInvoiceTree';
import type { InvoiceDetail, InvoiceForm as InvoiceFormData } from '../types';

/**
 * Formulir invoice untuk create maupun edit — keduanya memakai layout dan
 * aturan yang sama, hanya berbeda tujuan submit.
 */
const props = defineProps<{
    invoice?: InvoiceDetail | null;
    units: string[];
    /** Kode yang sudah disiapkan backend untuk invoice baru — lihat InvoiceService::nextCode(). */
    nextCode?: string;
}>();

const { t } = useI18n();

const isEdit = computed(() => Boolean(props.invoice));

const tree = useInvoiceTree(props.invoice?.items ?? []);

const { form, submit } = useAppForm<InvoiceFormData>({
    code: props.invoice?.code ?? props.nextCode ?? '',
    title: props.invoice?.title ?? '',
    client_name: props.invoice?.client_name ?? '',
    client_address: props.invoice?.client_address ?? '',
    location: props.invoice?.location ?? '',
    issue_date: props.invoice?.issue_date ?? new Date().toISOString().slice(0, 10),
    discount_type: props.invoice?.discount_type ?? 'amount',
    discount_value: props.invoice?.discount_value ?? 0,
    tax_percent: props.invoice?.tax_percent ?? 0,
    items: [],
});

// Rincian tinggal di composable pohon; ratakan tepat sebelum request dikirim
// supaya state form tidak perlu disinkronkan setiap ketikan.
form.transform((data) => ({ ...data, items: tree.toPayload() }));

/** Error validasi baris rincian ditampilkan sebagai satu pesan di atas tabel. */
const itemsError = computed<string | undefined>(() => {
    const entry = Object.entries(form.errors).find(([key]) => key.startsWith('items'));
    return entry ? (entry[1] as string) : undefined;
});

function onSubmit(): void {
    if (isEdit.value && props.invoice) {
        submit('put', `/invoices/${props.invoice.id}`);
        return;
    }
    submit('post', '/invoices');
}

function cancel(): void {
    router.visit(isEdit.value && props.invoice ? `/invoices/${props.invoice.id}` : '/invoices');
}

function onKeydown(event: KeyboardEvent): void {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
        event.preventDefault();
        onSubmit();
    }
}

onMounted(() => document.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => document.removeEventListener('keydown', onKeydown));
</script>

<template>
    <form class="space-y-5" @submit.prevent="onSubmit">
        <Card>
            <CardContent class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3">
                <FormField :label="t('invoices.fieldCode')" required :error="form.errors.code">
                    <Input v-model="form.code" readonly :placeholder="t('invoices.placeholderCode')">
                        <template #suffix><Sparkles class="h-4 w-4 text-[var(--brand-soft-fg)]" /></template>
                    </Input>
                </FormField>

                <FormField :label="t('invoices.fieldTitle')" required :error="form.errors.title" class="lg:col-span-2">
                    <Input v-model="form.title" :placeholder="t('invoices.placeholderTitle')" />
                </FormField>

                <FormField :label="t('invoices.fieldClient')" :error="form.errors.client_name">
                    <Input v-model="form.client_name" :placeholder="t('invoices.placeholderClient')" />
                </FormField>

                <FormField :label="t('invoices.fieldLocation')" :error="form.errors.location">
                    <Input v-model="form.location" :placeholder="t('invoices.placeholderLocation')" />
                </FormField>

                <FormField :label="t('invoices.fieldDate')" required :error="form.errors.issue_date">
                    <DatePicker v-model="form.issue_date" />
                </FormField>

                <FormField :label="t('invoices.fieldClientAddress')" :error="form.errors.client_address" class="sm:col-span-2 lg:col-span-3">
                    <Textarea v-model="form.client_address" :rows="2" :placeholder="t('invoices.placeholderAddress')" />
                </FormField>
            </CardContent>
        </Card>

        <InvoiceBuilder :tree="tree" :units="units" :error="itemsError" />

        <div class="grid gap-5 lg:grid-cols-[1fr_360px]">
            <div class="hidden lg:block" />
            <InvoiceSummary
                editable
                :subtotal="tree.subtotal.value"
                :discount-type="form.discount_type"
                :discount-value="form.discount_value"
                :tax-percent="form.tax_percent"
                @update:discount-type="form.discount_type = $event"
                @update:discount-value="form.discount_value = $event"
                @update:tax-percent="form.tax_percent = $event"
            />
        </div>

        <div class="flex flex-wrap justify-end gap-2">
            <Button variant="outline" type="button" @click="cancel">
                <X class="h-4 w-4" /> {{ t('common.cancel') }}
            </Button>
            <Button type="submit" :loading="form.processing">
                <Save class="h-4 w-4" /> {{ isEdit ? t('invoices.saveEdit') : t('invoices.saveNew') }}
            </Button>
        </div>
    </form>
</template>
