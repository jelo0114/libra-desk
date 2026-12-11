<script setup>
defineProps({
    label: {
        type: String,
        required: true,
    },
    value: {
        type: [String, Number],
        required: true,
    },
    tone: {
        type: String,
        default: 'default', // 'default' | 'warning' | 'danger' | 'success'
    },
});
</script>

<template>
    <div class="rounded-2xl border border-stone-200/80 bg-white p-4 sm:p-5 shadow-xs">
        <div class="flex items-center justify-between gap-3">
            <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">
                {{ label }}
            </span>
            <div
                :class="[
                    'flex h-8 w-8 items-center justify-center rounded-lg',
                    tone === 'danger'
                        ? 'bg-red-50 text-red-600'
                        : tone === 'warning'
                          ? 'bg-amber-50 text-amber-700'
                          : 'bg-[#D8F3DC] text-[#1B4332]',
                ]"
            >
                <slot name="icon" />
            </div>
        </div>
        <p
            :class="[
                'mt-3 font-serif text-2xl sm:text-3xl font-semibold',
                tone === 'danger'
                    ? 'text-red-700'
                    : tone === 'warning'
                      ? 'text-amber-700'
                      : 'text-[#1B4332]',
            ]"
        >
            {{ value }}
        </p>
    </div>
</template>
