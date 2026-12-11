<script setup>
import { X } from 'lucide-vue-next';

defineProps({
    open: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        required: true,
    },
    message: {
        type: String,
        required: true,
    },
    confirmLabel: {
        type: String,
        default: 'Confirm',
    },
    danger: {
        type: Boolean,
        default: false,
    },
    loading: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close', 'confirm']);
</script>

<template>
    <div
        v-if="open"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 backdrop-blur-[1px]"
        @click.self="!loading && emit('close')"
    >
        <div class="w-full max-w-md rounded-2xl border border-stone-200 bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between gap-4">
                <h3 class="font-serif text-lg font-semibold text-[#1F2937]">
                    {{ title }}
                </h3>
                <button
                    type="button"
                    :disabled="loading"
                    @click="emit('close')"
                    class="rounded-lg p-1 text-gray-400 hover:bg-stone-100 hover:text-gray-600"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>

            <p class="mt-2.5 text-sm leading-relaxed text-gray-600">
                {{ message }}
            </p>

            <div class="mt-6 flex items-center justify-end gap-2.5">
                <button
                    type="button"
                    :disabled="loading"
                    @click="emit('close')"
                    class="rounded-xl border border-stone-200 bg-white px-4 py-2 text-xs font-semibold text-[#1F2937] hover:bg-stone-50 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    :disabled="loading"
                    @click="emit('confirm')"
                    :class="[
                        'rounded-xl px-4 py-2 text-xs font-semibold text-white shadow-xs transition disabled:cursor-not-allowed disabled:opacity-50',
                        danger
                            ? 'bg-red-600 hover:bg-red-700'
                            : 'bg-[#1B4332] hover:bg-[#40916C]',
                    ]"
                >
                    {{ loading ? 'Processing...' : confirmLabel }}
                </button>
            </div>
        </div>
    </div>
</template>
