<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import BookDetailsModal from '@/Components/Borrower/BookDetailsModal.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useBorrowerPrototype } from '@/Stores/borrowerPrototypeStore';
import { BookOpen, LayoutGrid, List, Search } from 'lucide-vue-next';

defineProps({ prototypeMode: { type: Boolean, default: false } });

const { state, limitReached, hasActiveBookTransaction, requestToBorrow } = useBorrowerPrototype();

const search = ref('');
const category = ref('All');
const availability = ref('All');
const sortBy = ref('title');
const viewMode = ref('grid');

const selectedBook = ref(null);
const confirmBorrowBook = ref(null);

const filteredBooks = computed(() => {
    const q = search.value.trim().toLowerCase();
    return state.books
        .filter((b) => {
            const matchesQuery =
                !q ||
                b.title.toLowerCase().includes(q) ||
                b.author.toLowerCase().includes(q) ||
                b.isbn.toLowerCase().includes(q);
            const matchesCategory = category.value === 'All' || b.category === category.value;
            const matchesAvail =
                availability.value === 'All' ||
                (availability.value === 'Available' && b.availableCopies > 0) ||
                (availability.value === 'Unavailable' && b.availableCopies === 0);
            return matchesQuery && matchesCategory && matchesAvail;
        })
        .sort((a, b) => {
            if (sortBy.value === 'author') return a.author.localeCompare(b.author);
            if (sortBy.value === 'year') return b.publishedYear - a.publishedYear;
            return a.title.localeCompare(b.title);
        });
});

const canBorrowBook = (book) =>
    book && book.availableCopies > 0 && !limitReached.value && !hasActiveBookTransaction(book.id);

const disabledReason = (book) => {
    if (!book) return '';
    if (book.availableCopies <= 0) return 'Unavailable';
    if (hasActiveBookTransaction(book.id)) return 'Already requested or borrowed';
    if (limitReached.value) return 'Borrowing limit reached (3/3)';
    return '';
};

const handleConfirmBorrow = () => {
    if (confirmBorrowBook.value) {
        requestToBorrow(confirmBorrowBook.value.id);
        confirmBorrowBook.value = null;
        selectedBook.value = null;
    }
};
</script>

<template>
    <Head title="Book Catalog" />

    <BorrowerLayout title="Book Catalog" :prototype-mode="prototypeMode">
        <div class="space-y-6">
            <!-- Search & Filters -->
            <div class="rounded-2xl border border-stone-200/80 bg-white p-4 sm:p-5 shadow-xs space-y-4">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-4">
                    <div class="relative md:col-span-2">
                        <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Search by title, author, or ISBN..."
                            class="w-full rounded-xl border border-stone-200 bg-white pl-10 pr-4 py-2 text-sm focus:border-[#40916C] focus:outline-none focus:ring-2 focus:ring-[#D8F3DC]"
                        />
                    </div>

                    <select
                        v-model="category"
                        class="rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm focus:border-[#40916C] focus:outline-none"
                    >
                        <option value="All">All Categories</option>
                        <option v-for="cat in state.categories" :key="cat" :value="cat">{{ cat }}</option>
                    </select>

                    <div class="flex items-center gap-2">
                        <select
                            v-model="availability"
                            class="flex-1 rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm focus:border-[#40916C] focus:outline-none"
                        >
                            <option value="All">All Status</option>
                            <option value="Available">Available</option>
                            <option value="Unavailable">Unavailable</option>
                        </select>

                        <button
                            type="button"
                            @click="viewMode = viewMode === 'grid' ? 'list' : 'grid'"
                            :title="viewMode === 'grid' ? 'Switch to List View' : 'Switch to Grid View'"
                            class="rounded-xl border border-stone-200 p-2 text-[#1B4332] hover:bg-[#F8F5EE]"
                        >
                            <List v-if="viewMode === 'grid'" class="h-4 w-4" />
                            <LayoutGrid v-else class="h-4 w-4" />
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs text-gray-500">
                    <span>Showing {{ filteredBooks.length }} of {{ state.books.length }} books</span>
                    <div class="flex items-center gap-2">
                        <span>Sort by:</span>
                        <select v-model="sortBy" class="rounded-lg border border-stone-200 bg-white px-2 py-1 text-xs">
                            <option value="title">Title (A–Z)</option>
                            <option value="author">Author (A–Z)</option>
                            <option value="year">Newest</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <EmptyState v-if="filteredBooks.length === 0" title="No matching books found" />

            <!-- Grid View -->
            <div v-else-if="viewMode === 'grid'" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="book in filteredBooks"
                    :key="book.id"
                    class="flex flex-col justify-between rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs"
                >
                    <div>
                        <div
                            class="flex h-28 w-full items-center justify-center rounded-xl text-white mb-4"
                            :style="{ backgroundColor: book.coverColor }"
                        >
                            <BookOpen class="h-8 w-8" />
                        </div>
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="font-serif text-base font-semibold text-[#1F2937]">{{ book.title }}</h3>
                            <StatusBadge :status="book.availableCopies > 0 ? 'Available' : 'Unavailable'" />
                        </div>
                        <p class="mt-1 text-xs text-gray-500">{{ book.author }} &middot; {{ book.category }}</p>
                        <p class="mt-2 text-xs text-gray-600">
                            Available copies: <span class="font-semibold text-[#1B4332]">{{ book.availableCopies }}/{{ book.totalCopies }}</span>
                        </p>
                    </div>

                    <div class="mt-4 flex items-center gap-2 pt-3 border-t border-stone-100">
                        <button
                            type="button"
                            @click="selectedBook = book"
                            class="flex-1 rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs font-semibold text-[#1F2937] hover:bg-stone-50"
                        >
                            View Details
                        </button>
                        <button
                            type="button"
                            :disabled="!canBorrowBook(book)"
                            @click="confirmBorrowBook = book"
                            class="flex-1 rounded-xl bg-[#1B4332] px-3 py-2 text-xs font-semibold text-white hover:bg-[#40916C] disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            Request to Borrow
                        </button>
                    </div>
                </div>
            </div>

            <!-- List View -->
            <div v-else class="space-y-3">
                <div
                    v-for="book in filteredBooks"
                    :key="book.id"
                    class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs"
                >
                    <div class="flex items-center gap-4">
                        <div
                            class="flex h-14 w-11 shrink-0 items-center justify-center rounded-lg text-white"
                            :style="{ backgroundColor: book.coverColor }"
                        >
                            <BookOpen class="h-5 w-5" />
                        </div>
                        <div>
                            <h3 class="font-serif text-base font-semibold text-[#1F2937]">{{ book.title }}</h3>
                            <p class="text-xs text-gray-500">{{ book.author }} &middot; {{ book.category }} &middot; ISBN {{ book.isbn }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <StatusBadge :status="book.availableCopies > 0 ? 'Available' : 'Unavailable'" />
                        <button
                            type="button"
                            @click="selectedBook = book"
                            class="rounded-xl border border-stone-200 px-3 py-2 text-xs font-semibold text-[#1F2937] hover:bg-stone-50"
                        >
                            Details
                        </button>
                        <button
                            type="button"
                            :disabled="!canBorrowBook(book)"
                            @click="confirmBorrowBook = book"
                            class="rounded-xl bg-[#1B4332] px-3 py-2 text-xs font-semibold text-white hover:bg-[#40916C] disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            Request to Borrow
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <BookDetailsModal
            :book="selectedBook"
            :can-borrow="canBorrowBook(selectedBook)"
            :disabled-reason="disabledReason(selectedBook)"
            @close="selectedBook = null"
            @borrow="confirmBorrowBook = $event"
        />

        <ConfirmModal
            :open="!!confirmBorrowBook"
            title="Confirm Borrowing Request"
            :message="`Submit a borrowing request for '${confirmBorrowBook?.title}'?`"
            confirm-label="Submit Request"
            @close="confirmBorrowBook = null"
            @confirm="handleConfirmBorrow"
        />
    </BorrowerLayout>
</template>
