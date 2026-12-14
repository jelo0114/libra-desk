<script setup>
defineProps({
    modelValue: { type: Boolean, required: true },
    label: { type: String, required: true },
    description: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
});

defineEmits(['update:modelValue']);
</script>

<template>
    <div class="flex items-center justify-between gap-4 text-sm">
        <span class="min-w-0">
            <span class="block font-medium text-[#1F2937]">{{ label }}</span>
            <span v-if="description" class="mt-0.5 block text-xs text-gray-500">{{ description }}</span>
        </span>
        <button
            type="button"
            role="switch"
            :aria-label="label"
            :aria-checked="modelValue"
            :disabled="disabled"
            class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#40916C] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
            :class="modelValue ? 'bg-[#40916C]' : 'bg-stone-300'"
            @click="$emit('update:modelValue', !modelValue)"
        >
            <span
                aria-hidden="true"
                class="inline-block h-5 w-5 rounded-full bg-white shadow-sm transition-transform"
                :class="modelValue ? 'translate-x-5' : 'translate-x-0.5'"
            />
        </button>
    </div>
</template>
