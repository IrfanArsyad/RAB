<script setup lang="ts">
import { cn } from '@/lib/utils';

/**
 * Input teks rapat khusus sel tabel builder: border baru muncul saat hover/fokus
 * supaya tabel tetap terbaca seperti dokumen, bukan seperti formulir.
 */
withDefaults(
    defineProps<{
        modelValue: string | null;
        placeholder?: string;
        disabled?: boolean;
        bold?: boolean;
        uppercase?: boolean;
        /** id <datalist> untuk saran isian (dipakai kolom satuan). */
        list?: string;
        class?: string;
    }>(),
    { disabled: false, bold: false, uppercase: false },
);

const emit = defineEmits<{ 'update:modelValue': [value: string] }>();
</script>

<template>
    <input
        type="text"
        :value="modelValue ?? ''"
        :placeholder="placeholder"
        :disabled="disabled"
        :list="list"
        :class="
            cn(
                'inv-cell',
                bold ? 'font-semibold' : '',
                uppercase ? 'uppercase' : '',
                $props.class,
            )
        "
        @input="emit('update:modelValue', ($event.target as HTMLInputElement).value)"
    />
</template>
