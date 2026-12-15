<script setup>
import { Bell, X } from 'lucide-vue-next';

defineProps({
    notification: { type: Object, default: null },
});

defineEmits(['close']);
</script>

<template>
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div v-if="notification" class="fixed inset-0 z-[60] flex items-center justify-center bg-[#0F172A]/50 p-4" role="dialog" aria-modal="true" aria-labelledby="notification-detail-title" @click.self="$emit('close')">
            <article class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
                <header class="flex items-start justify-between gap-4 bg-[#0F172A] px-5 py-4 text-white">
                    <div class="flex items-start gap-3">
                        <span class="rounded-xl bg-white/10 p-2"><Bell class="h-4 w-4" /></span>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-blue-200">Notification details</p>
                            <h2 id="notification-detail-title" class="mt-1 text-base font-semibold">{{ notification.title }}</h2>
                        </div>
                    </div>
                    <button type="button" class="rounded-lg p-1.5 text-slate-300 hover:bg-white/10 hover:text-white" aria-label="Close notification details" @click="$emit('close')"><X class="h-4 w-4" /></button>
                </header>
                <div class="space-y-4 p-5">
                    <p class="whitespace-pre-line text-sm leading-6 text-slate-700">{{ notification.message }}</p>
                    <p class="border-t border-slate-100 pt-3 text-xs text-slate-400">{{ notification.createdAt || notification.date || 'Notification' }}</p>
                    <div class="flex justify-end">
                        <button type="button" class="rounded-xl bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700" @click="$emit('close')">Got it</button>
                    </div>
                </div>
            </article>
        </div>
    </Transition>
</template>
