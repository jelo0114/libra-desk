<script setup>
defineProps({
    page: { type: Number, required: true },
    totalPages: { type: Number, required: true },
    totalItems: { type: Number, required: true },
});

const emit = defineEmits(['update:page']);
</script>

<template>
    <div v-if="totalPages > 1" class="flex items-center justify-between rounded-2xl border border-stone-200/80 bg-white px-4 py-3 text-xs text-gray-600 shadow-xs">
        <span>Page {{ page }} of {{ totalPages }} ({{ totalItems }} items)</span>
        <div class="flex items-center gap-2">
            <button
                type="button"
                :disabled="page <= 1"
                @click="emit('update:page', page - 1)"
                class="rounded-lg border border-stone-200 px-3 py-1 font-semibold hover:bg-stone-50 disabled:opacity-40"
            >
                Previous
            </button>
            <button
                type="button"
                :disabled="page >= totalPages"
                @click="emit('update:page', page + 1)"
                class="rounded-lg border border-stone-200 px-3 py-1 font-semibold hover:bg-stone-50 disabled:opacity-40"
            >
                Next
            </button>
        </div>
    </div>
</template>
