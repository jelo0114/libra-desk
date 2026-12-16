<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { AlertTriangle, CheckCircle2, Info, X } from 'lucide-vue-next';

const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, required: true },
    description: { type: String, default: '' },
    message: { type: String, default: '' },
    recordName: { type: String, default: '' },
    confirmLabel: { type: String, default: 'Confirm' },
    cancelLabel: { type: String, default: 'Cancel' },
    variant: {
        type: String,
        default: 'warning',
        validator: (value) => ['warning', 'success', 'information', 'destructive'].includes(value),
    },
    danger: { type: Boolean, default: false },
    loading: { type: Boolean, default: false },
    confirmDisabled: { type: Boolean, default: false },
    error: { type: String, default: '' },
});

const emit = defineEmits(['close', 'confirm']);
const panel = ref(null);
const cancelButton = ref(null);
let previouslyFocused = null;

const activeVariant = computed(() => (props.danger ? 'destructive' : props.variant));
const icon = computed(() => ({
    warning: AlertTriangle,
    success: CheckCircle2,
    information: Info,
    destructive: AlertTriangle,
}[activeVariant.value]));
const iconClasses = computed(() => ({
    warning: 'bg-amber-50 text-amber-700',
    success: 'bg-[#D8F3DC] text-[#1B4332]',
    information: 'bg-stone-100 text-gray-700',
    destructive: 'bg-red-50 text-red-700',
}[activeVariant.value]));
const confirmClasses = computed(() => ({
    warning: 'bg-amber-600 hover:bg-amber-700 focus-visible:ring-amber-300',
    success: 'bg-[#1B4332] hover:bg-[#40916C] focus-visible:ring-[#40916C]',
    information: 'bg-[#1B4332] hover:bg-[#40916C] focus-visible:ring-[#40916C]',
    destructive: 'bg-red-600 hover:bg-red-700 focus-visible:ring-red-300',
}[activeVariant.value]));

const close = () => {
    if (!props.loading) emit('close');
};

const trapFocus = (event) => {
    if (event.key !== 'Tab') return;

    const focusable = panel.value?.querySelectorAll(
        'button:not(:disabled), [href], input:not(:disabled), select:not(:disabled), textarea:not(:disabled), [tabindex]:not([tabindex="-1"])',
    );
    if (!focusable?.length) return;

    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
};

watch(() => props.open, async (isOpen) => {
    if (isOpen) {
        previouslyFocused = document.activeElement;
        await nextTick();
        cancelButton.value?.focus();
        return;
    }

    previouslyFocused?.focus?.();
    previouslyFocused = null;
});
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="open"
                class="fixed inset-0 z-[100] flex items-center justify-center bg-black/45 p-4 backdrop-blur-[1px]"
                @click.self="close"
                @keydown.esc.stop.prevent="close"
                @keydown="trapFocus"
            >
                <section
                    ref="panel"
                    role="alertdialog"
                    aria-modal="true"
                    aria-labelledby="confirmation-modal-title"
                    aria-describedby="confirmation-modal-description"
                    class="w-full max-w-md rounded-2xl border border-stone-200 bg-white p-5 shadow-2xl sm:p-6"
                >
                    <div class="flex items-start gap-3">
                        <span
                            aria-hidden="true"
                            class="mt-0.5 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full"
                            :class="iconClasses"
                        >
                            <component :is="icon" class="h-5 w-5" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <h2 id="confirmation-modal-title" class="text-lg font-semibold text-[#1F2937]">
                                {{ title }}
                            </h2>
                            <p
                                v-if="recordName"
                                class="mt-1 break-words text-sm font-semibold text-gray-800"
                            >
                                {{ recordName }}
                            </p>
                            <p id="confirmation-modal-description" class="mt-2 text-sm leading-relaxed text-gray-600">
                                {{ description || message }}
                            </p>
                        </div>
                        <button
                            type="button"
                            aria-label="Close dialog"
                            :disabled="loading"
                            class="rounded-lg p-1 text-gray-400 transition hover:bg-stone-100 hover:text-gray-700 disabled:cursor-not-allowed disabled:opacity-50"
                            @click="close"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <div v-if="$slots.default" class="mt-4">
                        <slot />
                    </div>

                    <p v-if="error" role="alert" class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">
                        {{ error }}
                    </p>

                    <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <button
                            ref="cancelButton"
                            type="button"
                            :disabled="loading"
                            class="rounded-xl border border-stone-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 disabled:cursor-not-allowed disabled:opacity-50"
                            @click="close"
                        >
                            {{ cancelLabel }}
                        </button>
                        <button
                            type="button"
                            :disabled="loading || confirmDisabled"
                            :class="[
                                'inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold text-white transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-wait disabled:opacity-60',
                                confirmClasses,
                            ]"
                            @click="emit('confirm')"
                        >
                            {{ loading ? 'Processing…' : confirmLabel }}
                        </button>
                    </div>
                </section>
            </div>
        </Transition>
    </Teleport>
</template>
