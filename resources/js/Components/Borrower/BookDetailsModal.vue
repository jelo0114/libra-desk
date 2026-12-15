<script setup>
import { BookOpen, X } from 'lucide-vue-next';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';

defineProps({
    book: {
        type: Object,
        default: null,
    },
    canBorrow: {
        type: Boolean,
        default: false,
    },
    disabledReason: {
        type: String,
        default: '',
    },
    canReturn: {
        type: Boolean,
        default: false,
    },
    returnPending: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close', 'borrow', 'return']);
</script>

<template>
    <div
        v-if="book"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 backdrop-blur-[1px]"
        @click.self="emit('close')"
    >
        <div class="w-full max-w-lg rounded-2xl border border-stone-200 bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-12 w-10 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-[#F8F5EE] text-[#1B4332] shadow-xs">
                        <img v-if="book.coverImageUrl" :src="book.coverImageUrl" :alt="`${book.title} cover`" class="h-full w-full object-cover" />
                        <BookOpen v-else class="h-5 w-5" />
                    </div>
                    <div>
                        <h3 class="font-serif text-lg font-semibold text-[#1F2937]">
                            {{ book.title }}
                        </h3>
                        <p class="text-xs text-gray-500">by {{ book.author }}</p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="emit('close')"
                    class="rounded-lg p-1 text-gray-400 hover:bg-stone-100 hover:text-gray-600"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>

            <div class="mt-5 space-y-3 text-sm text-gray-600">
                <p class="leading-relaxed">{{ book.description }}</p>

                <div class="grid grid-cols-2 gap-3 rounded-xl border border-stone-100 bg-[#F8F5EE] p-3.5 text-xs">
                    <div class="col-span-2">
                        <span class="text-gray-500">Book Identifier</span>
                        <p class="font-mono font-semibold text-[#1F2937]">{{ book.bookCode }}</p>
                    </div>
                    <div>
                        <span class="text-gray-500">ISBN</span>
                        <p class="font-semibold text-[#1F2937]">{{ book.isbn }}</p>
                    </div>
                    <div>
                        <span class="text-gray-500">Category</span>
                        <p class="font-semibold text-[#1F2937]">{{ book.category }}</p>
                    </div>
                    <div>
                        <span class="text-gray-500">Published</span>
                        <p class="font-semibold text-[#1F2937]">{{ book.publicationYear || '—' }}</p>
                    </div>
                    <div>
                        <span class="text-gray-500">Availability</span>
                        <div class="mt-0.5 flex items-center gap-2">
                            <StatusBadge :status="book.availableCopies > 0 ? 'Available' : 'Unavailable'" />
                            <span class="font-semibold text-[#1F2937]">
                                {{ book.availableCopies }}/{{ book.totalCopies }}
                            </span>
                        </div>
                    </div>
                </div>

                <p v-if="disabledReason" class="text-xs font-medium text-amber-700">
                    {{ disabledReason }}
                </p>
            </div>

            <div class="mt-6 flex items-center justify-end gap-2.5">
                <button
                    type="button"
                    @click="emit('close')"
                    class="rounded-xl border border-stone-200 bg-white px-4 py-2 text-xs font-semibold text-[#1F2937] hover:bg-stone-50"
                >
                    Close
                </button>
                <button
                    v-if="canReturn"
                    type="button"
                    @click="emit('return', book)"
                    class="rounded-xl bg-[#1B4332] px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-[#40916C]"
                >
                    Request Return
                </button>
                <span
                    v-else-if="returnPending"
                    class="rounded-xl bg-amber-50 px-4 py-2 text-xs font-semibold text-amber-800"
                >
                    Return Pending
                </span>
                <button
                    v-else
                    type="button"
                    :disabled="!canBorrow"
                    @click="emit('borrow', book)"
                    class="rounded-xl bg-[#1B4332] px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-[#40916C] disabled:cursor-not-allowed disabled:opacity-50"
                >
                    Request to Borrow
                </button>
            </div>
        </div>
    </div>
</template>
