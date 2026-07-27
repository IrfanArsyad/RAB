<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppLayout from '@/layouts/AppLayout.vue';
import PageHeader from '@/components/shared/PageHeader.vue';
import InvoiceForm from './components/InvoiceForm.vue';
import type { InvoiceDetail } from './types';

const props = defineProps<{ invoice: InvoiceDetail; units: string[] }>();

const { t } = useI18n();

const heading = computed(() => t('invoices.edit', { code: props.invoice.code }));
</script>

<template>
    <Head :title="heading" />
    <AppLayout>
        <div class="space-y-5">
            <PageHeader
                :title="heading"
                :description="invoice.title"
                :breadcrumbs="[
                    { label: t('invoices.title'), href: '/invoices' },
                    { label: invoice.code, href: `/invoices/${invoice.id}` },
                    { label: t('common.edit') },
                ]"
            />

            <InvoiceForm :invoice="invoice" :units="units" />
        </div>
    </AppLayout>
</template>
