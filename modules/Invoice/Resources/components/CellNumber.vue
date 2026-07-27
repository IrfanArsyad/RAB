<script setup lang="ts">
import { computed, ref } from 'vue';
import { cn } from '@/lib/utils';
import { formatNumber, parseNumber } from '../format';

/**
 * Input angka rapat untuk sel tabel.
 *
 * Saat tidak difokus, nilai ditampilkan terformat ("1.257.523"). Begitu
 * difokus, isinya berganti ke bentuk mentah yang mudah diketik ("1257523" /
 * "40,69") supaya pemisah ribuan tidak ikut terhapus-ketik.
 */
const props = withDefaults(
    defineProps<{
        modelValue: number | null;
        decimals?: number;
        placeholder?: string;
        disabled?: boolean;
        class?: string;
    }>(),
    { decimals: 0, disabled: false },
);

const emit = defineEmits<{ 'update:modelValue': [value: number | null] }>();

const focused = ref(false);
const raw = ref('');

const display = computed(() => {
    if (focused.value) return raw.value;
    if (props.modelValue === null) return '';
    return formatNumber(props.modelValue, Number.isInteger(props.modelValue) ? 0 : props.decimals);
});

function onFocus(event: FocusEvent): void {
    focused.value = true;
    raw.value = props.modelValue === null ? '' : String(props.modelValue).replace('.', ',');
    (event.target as HTMLInputElement).select();
}

function onInput(event: Event): void {
    raw.value = (event.target as HTMLInputElement).value;
    emit('update:modelValue', parseNumber(raw.value));
}

function onBlur(): void {
    focused.value = false;
    raw.value = '';
}
</script>

<template>
    <input
        type="text"
        inputmode="decimal"
        :value="display"
        :placeholder="placeholder"
        :disabled="disabled"
        :class="cn('inv-cell inv-cell--number', $props.class)"
        @focus="onFocus"
        @input="onInput"
        @blur="onBlur"
    />
</template>
