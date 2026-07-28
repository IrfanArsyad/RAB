<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { Sparkles } from 'lucide-vue-next';
import { FormField } from '@/components/ui/FormField';
import { Input } from '@/components/ui/Input';
import { FormModal } from '@/components/ui/Modal';
import { Select } from '@/components/ui/Select';
import { Switch } from '@/components/ui/Switch';
import { Textarea } from '@/components/ui/Textarea';
import type { CustomerRow, SelectOption } from '../../types';

const props = defineProps<{
    modelValue: boolean;
    customer: CustomerRow | null;
    partyTypes: SelectOption[];
    /** Kode yang sudah disiapkan backend untuk pelanggan baru — lihat CustomerRepository::nextCode(). */
    nextCode: string;
}>();

const emit = defineEmits<{ 'update:modelValue': [v: boolean] }>();

const { t } = useI18n();

const blank = {
    code: '',
    name: '',
    type: 'company',
    npwp: '',
    contact_person: '',
    phone: '',
    email: '',
    address: '',
    city: '',
    payment_term_days: 0,
    notes: '',
    is_active: true,
};

const form = useForm({ ...blank });

const isEditing = computed(() => Boolean(props.customer));

const typeOptions = computed(() =>
    props.partyTypes.map((option) => ({ label: option.label, value: option.value })),
);

watch(
    () => props.modelValue,
    (open) => {
        if (!open) return;
        form.clearErrors();
        Object.assign(form, props.customer ? { ...blank, ...props.customer } : { ...blank, code: props.nextCode });
    },
);

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => emit('update:modelValue', false),
    };

    if (props.customer) {
        form.put(`/master/customers/${props.customer.id}`, options);
        return;
    }
    form.post('/master/customers', options);
}
</script>

<template>
    <FormModal
        :model-value="modelValue"
        :title="isEditing ? t('master.customers.edit') : t('master.customers.create')"
        :description="t('master.customers.description')"
        size="xl"
        :processing="form.processing"
        @update:model-value="(v) => emit('update:modelValue', v)"
        @submit="submit"
        @cancel="emit('update:modelValue', false)"
    >
        <div class="grid gap-3.5 sm:grid-cols-2">
            <FormField :label="t('master.code')" :error="form.errors.code" required>
                <Input v-model="form.code" readonly placeholder="CUST-001">
                    <template #suffix><Sparkles class="h-4 w-4 text-[var(--brand-soft-fg)]" /></template>
                </Input>
            </FormField>
            <FormField :label="t('master.type')" :error="form.errors.type" required>
                <Select v-model="form.type" :options="typeOptions" />
            </FormField>

            <FormField :label="t('master.name')" :error="form.errors.name" required class="sm:col-span-2">
                <Input v-model="form.name" placeholder="PT. Contoh Properti" />
            </FormField>

            <FormField :label="t('master.npwp')" :error="form.errors.npwp">
                <Input v-model="form.npwp" />
            </FormField>
            <FormField
                :label="t('master.paymentTerm')"
                :hint="t('master.paymentTermHint')"
                :error="form.errors.payment_term_days"
            >
                <Input v-model="form.payment_term_days" type="number" />
            </FormField>

            <FormField :label="t('master.contactPerson')" :error="form.errors.contact_person">
                <Input v-model="form.contact_person" />
            </FormField>
            <FormField :label="t('master.phone')" :error="form.errors.phone">
                <Input v-model="form.phone" />
            </FormField>

            <FormField :label="t('master.email')" :error="form.errors.email">
                <Input v-model="form.email" type="email" />
            </FormField>
            <FormField :label="t('master.city')" :error="form.errors.city">
                <Input v-model="form.city" placeholder="Jakarta Selatan" />
            </FormField>

            <FormField :label="t('master.address')" :error="form.errors.address" class="sm:col-span-2">
                <Textarea v-model="form.address" :rows="2" />
            </FormField>
            <FormField :label="t('master.notes')" :error="form.errors.notes" class="sm:col-span-2">
                <Textarea v-model="form.notes" :rows="2" />
            </FormField>

            <FormField :label="t('master.status')">
                <label class="inline-flex cursor-pointer items-center gap-2">
                    <Switch v-model="form.is_active" />
                    <span class="text-sm">{{ form.is_active ? t('common.active') : t('common.inactive') }}</span>
                </label>
            </FormField>
        </div>
    </FormModal>
</template>
