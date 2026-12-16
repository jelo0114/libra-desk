<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
    modelValue: { type: [Number, String], default: 0 },
    id: { type: String, default: undefined },
    disabled: { type: Boolean, default: false },
    placeholder: { type: String, default: '0.00' },
});

const emit = defineEmits(['update:modelValue']);

const formatCurrency = (val) => {
    const num = Number(val);
    if (!Number.isFinite(num) || num < 0) return '0.00';
    return num.toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
};

const isFocused = ref(false);
const displayValue = ref(formatCurrency(props.modelValue));

watch(
    () => props.modelValue,
    (next) => {
        if (!isFocused.value) {
            displayValue.value = formatCurrency(next);
        }
    }
);

const onFocus = (e) => {
    isFocused.value = true;
    const num = Number(props.modelValue || 0);
    displayValue.value = num === 0 ? '' : String(num);
    requestAnimationFrame(() => e.target?.select?.());
};

const onInput = (e) => {
    let raw = String(e.target.value || '').replace(/[^0-9.]/g, '');
    const parts = raw.split('.');
    if (parts.length > 2) {
        raw = `${parts[0]}.${parts.slice(1).join('')}`;
    }
    if (parts[1]?.length > 2) {
        raw = `${parts[0]}.${parts[1].slice(0, 2)}`;
    }
    displayValue.value = raw;
    const numeric = raw === '' || raw === '.' ? 0 : Number(raw);
    emit('update:modelValue', Number.isFinite(numeric) && numeric >= 0 ? numeric : 0);
};

const onBlur = () => {
    isFocused.value = false;
    displayValue.value = formatCurrency(props.modelValue);
};

const formattedHint = computed(() => formatCurrency(props.modelValue));
</script>

<template>
    <div class="relative">
        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-gray-500">₱</span>
        <input
            :id="id"
            type="text"
            inputmode="decimal"
            :value="displayValue"
            :disabled="disabled"
            :placeholder="placeholder"
            :aria-label="`Amount ${formattedHint}`"
            @focus="onFocus"
            @input="onInput"
            @blur="onBlur"
            class="w-full rounded-xl border border-stone-200 bg-white pl-7 pr-3 py-2 text-sm font-medium text-[#1F2937] focus:border-[#40916C] focus:outline-none focus:ring-2 focus:ring-[#D8F3DC] disabled:bg-stone-50"
        />
    </div>
</template>
