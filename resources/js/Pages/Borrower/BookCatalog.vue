<script setup>
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import BookDetailsModal from '@/Components/Borrower/BookDetailsModal.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useInertiaPolling } from '@/Composables/useInertiaPolling';
import { BookOpen, Grid2X2, List, Search } from 'lucide-vue-next';

const props = defineProps({
    books: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    settings: { type: Object, default: () => ({ borrowingLimit: 3 }) },
    borrowingCount: { type: Number, default: 0 },
    activeBookIds: { type: Array, default: () => [] },
    requestedBookIds: { type: Array, default: () => [] },
});

const page = usePage();
const search = ref('');
const selectedCategory = ref('All');
const viewMode = ref('grid');
const selectedBook = ref(null);
const confirmBorrowBook = ref(null);
const requestError = ref('');
const isRequesting = ref(false);

const filteredBooks = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.books.filter((book) => {
        const matchesSearch = !query
            || book.title.toLowerCase().includes(query)
            || book.author.toLowerCase().includes(query)
            || (book.bookCode || '').toLowerCase().includes(query)
            || (book.isbn || '').toLowerCase().includes(query);
        const matchesCategory = selectedCategory.value === 'All' || book.category === selectedCategory.value;

        return matchesSearch && matchesCategory;
    });
});

const disabledReason = (book) => {
    if (props.activeBookIds.includes(book.id)) return 'You already have an active borrowing for this book.';
    if (props.requestedBookIds.includes(book.id)) return 'You already have a pending request for this book.';
    if (props.borrowingCount >= props.settings.borrowingLimit) return `You have reached the limit of ${props.settings.borrowingLimit} active borrowings.`;
    if (book.availableCopies < 1) return 'No copies are currently available.';

    return '';
};

const canBorrow = (book) => !disabledReason(book);

const submitRequest = () => {
    if (!confirmBorrowBook.value || isRequesting.value) return;

    isRequesting.value = true;
    requestError.value = '';
    router.post('/borrower_dashboard/requests', { book_id: confirmBorrowBook.value.id }, {
        preserveScroll: true,
        onSuccess: () => {
            confirmBorrowBook.value = null;
            selectedBook.value = null;
        },
        onError: (errors) => {
            requestError.value = Object.values(errors)[0] || 'Unable to submit your borrowing request.';
        },
        onFinish: () => {
            isRequesting.value = false;
        },
    });
};

useInertiaPolling(['books', 'categories', 'settings', 'borrowingCount', 'activeBookIds', 'requestedBookIds']);
</script>

<template>
    <Head title="Book Catalog" />
    <BorrowerLayout title="Book Catalog">
        <div class="space-y-5">
            <div v-if="page.props.flash?.status" role="status" class="rounded-xl border border-[#40916C]/30 bg-white px-4 py-3 text-sm font-medium text-[#1B4332]">
                {{ page.props.flash.status }}
            </div>
            <div v-if="requestError || page.props.errors?.book_id" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ requestError || page.props.errors?.book_id }}
            </div>

            <div class="flex flex-col gap-3 sm:flex-row">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input v-model="search" type="search" placeholder="Search title, author, ISBN, or book ID..." class="w-full rounded-xl border border-stone-200 bg-white py-2.5 pl-9 pr-3 text-sm" />
                </div>
                <select v-model="selectedCategory" aria-label="Filter by category" class="rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-sm">
                    <option value="All">All Categories</option>
                    <option v-for="category in categories" :key="category" :value="category">{{ category }}</option>
                </select>
                <div class="flex rounded-xl border border-stone-200 bg-white p-1">
                    <button type="button" aria-label="Grid view" @click="viewMode = 'grid'" :class="['rounded-lg p-2', viewMode === 'grid' ? 'bg-[#1B4332] text-white' : 'text-gray-500 hover:bg-stone-100']"><Grid2X2 class="h-4 w-4" /></button>
                    <button type="button" aria-label="List view" @click="viewMode = 'list'" :class="['rounded-lg p-2', viewMode === 'list' ? 'bg-[#1B4332] text-white' : 'text-gray-500 hover:bg-stone-100']"><List class="h-4 w-4" /></button>
                </div>
            </div>

            <EmptyState v-if="filteredBooks.length === 0" title="No books found" description="Try changing your search or category filter." />

            <div v-else-if="viewMode === 'grid'" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <button
                    v-for="book in filteredBooks"
                    :key="book.id"
                    type="button"
                    @click="selectedBook = book"
                    class="overflow-hidden rounded-2xl border border-stone-200/80 bg-white text-left shadow-xs transition hover:-translate-y-0.5 hover:shadow-md"
                >
                    <div class="flex h-44 items-center justify-center bg-[#F8F5EE]">
                        <img v-if="book.coverImageUrl" :src="book.coverImageUrl" :alt="`${book.title} cover`" class="h-full w-full object-contain" />
                        <BookOpen v-else class="h-12 w-12 text-[#40916C]" />
                    </div>
                    <div class="space-y-2 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <h2 class="line-clamp-2 font-serif text-base font-semibold text-[#1B4332]">{{ book.title }}</h2>
                            <StatusBadge :status="book.availableCopies > 0 ? 'Available' : 'Unavailable'" />
                        </div>
                        <p class="text-xs text-gray-500">by {{ book.author }}</p>
                        <p class="font-mono text-[11px] text-gray-500">{{ book.bookCode }}</p>
                        <div class="flex items-center justify-between pt-1 text-xs text-gray-500">
                            <span>{{ book.category }}</span>
                            <span>{{ book.availableCopies }} / {{ book.totalCopies }} available</span>
                        </div>
                    </div>
                </button>
            </div>

            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full min-w-[700px] text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase text-gray-500">
                        <tr><th class="px-4 py-3">Book</th><th class="px-4 py-3">Author</th><th class="px-4 py-3">Category</th><th class="px-4 py-3">ISBN</th><th class="px-4 py-3">Availability</th></tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="book in filteredBooks" :key="book.id" @click="selectedBook = book" class="cursor-pointer hover:bg-[#F8F5EE]/50">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <img v-if="book.coverImageUrl" :src="book.coverImageUrl" :alt="`${book.title} cover`" class="h-12 w-9 rounded object-cover" />
                                    <BookOpen v-else class="h-5 w-5 text-[#40916C]" />
                                    <span>
                                        <span class="block font-medium">{{ book.title }}</span>
                                        <span class="block font-mono text-[11px] text-gray-500">{{ book.bookCode }}</span>
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ book.author }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ book.category }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-gray-500">{{ book.isbn }}</td>
                            <td class="px-4 py-3"><StatusBadge :status="book.availableCopies > 0 ? `${book.availableCopies} Available` : 'Unavailable'" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <BookDetailsModal
            :book="selectedBook"
            :can-borrow="selectedBook ? canBorrow(selectedBook) : false"
            :disabled-reason="selectedBook ? disabledReason(selectedBook) : ''"
            @close="selectedBook = null"
            @borrow="(book) => { requestError = ''; confirmBorrowBook = book; }"
        />
        <ConfirmModal
            :open="!!confirmBorrowBook"
            title="Submit borrowing request?"
            :record-name="confirmBorrowBook?.title"
            description="Send this request to the library. It will require approval before the book is released."
            confirm-label="Send Request"
            variant="success"
            :loading="isRequesting"
            :error="requestError"
            @close="confirmBorrowBook = null"
            @confirm="submitRequest"
        />
    </BorrowerLayout>
</template>
