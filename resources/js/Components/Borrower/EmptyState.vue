<script setup>
import { Inbox } from 'lucide-vue-next';

defineProps({
    title: {
        type: String,
        default: 'No records found',
    },
    description: {
        type: String,
        default: 'Try adjusting your search or filter criteria.',
    },
});
</script>

<template>
    <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-stone-200 bg-white/60 px-6 py-12 text-center">
        <div class="flex h-11 w-11 items-center justify-center rounded-full bg-[#D8F3DC] text-[#1B4332]">
            <Inbox class="h-5 w-5" />
        </div>
        <h3 class="mt-3 font-serif text-base font-semibold text-[#1F2937]">{{ title }}</h3>
        <p class="mt-1 max-w-sm text-xs text-gray-500">{{ description }}</p>
    </div>
</template>
