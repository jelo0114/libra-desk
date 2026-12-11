<script setup>
import { BookOpen } from 'lucide-vue-next';

defineProps({
    variant: {
        type: String,
        default: 'dark', // 'dark' for light backgrounds, 'light' for dark green backgrounds
    },
    showTagline: {
        type: Boolean,
        default: true,
    },
    compact: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <div class="inline-flex items-center gap-3">
        <div
            :class="[
                'flex items-center justify-center rounded-xl transition-colors shadow-sm',
                compact ? 'h-10 w-10' : 'h-11 w-11',
                variant === 'light'
                    ? 'bg-[#D8F3DC]/15 border border-[#D8F3DC]/30 text-[#D8F3DC]'
                    : 'bg-[#1B4332] text-[#D8F3DC]',
            ]"
        >
            <BookOpen :class="compact ? 'h-5 w-5' : 'h-6 w-6'" :stroke-width="2" />
        </div>

        <div class="flex flex-col">
            <span
                :class="[
                    'font-serif font-semibold tracking-tight leading-none',
                    compact ? 'text-lg' : 'text-xl',
                    variant === 'light' ? 'text-white' : 'text-[#1B4332]',
                ]"
            >
                Libra Desk
            </span>
            <span
                v-if="showTagline"
                :class="[
                    'mt-1 text-xs font-medium tracking-wide',
                    variant === 'light' ? 'text-[#D8F3DC]/85' : 'text-[#40916C]',
                ]"
            >
                Your Gateway to Knowledge.
            </span>
        </div>
    </div>
</template>
