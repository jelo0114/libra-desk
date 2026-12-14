<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';
import SummaryCard from '@/Components/Borrower/SummaryCard.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import BookDetailsModal from '@/Components/Borrower/BookDetailsModal.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useInertiaPolling } from '@/Composables/useInertiaPolling';
import {
    AlertTriangle,
    ArrowRight,
    BookCheck,
    BookCopy,
    BookOpen,
    Clock,
    Receipt,
    Undo2,
} from 'lucide-vue-next';

const props = defineProps({
    borrower: { type: Object, default: () => ({ name: 'Borrower' }) },
    summary: { type: Object, default: () => ({ borrowedBooks: 0, pendingRequests: 0, returnedBooks: 0, overdueBooks: 0, unpaidFines: 0 }) },
    settings: { type: Object, default: () => ({ borrowingLimit: 3 }) },
    capacityUsed: { type: Number, default: 0 },
    remainingCapacity: { type: Number, default: 3 },
    activeBookIds: { type: Array, default: () => [] },
    requestedBookIds: { type: Array, default: () => [] },
    recentBorrowings: { type: Array, default: () => [] },
    recentRequests: { type: Array, default: () => [] },
    recentReturnRequests: { type: Array, default: () => [] },
    recommendedBooks: { type: Array, default: () => [] },
    recentlyAddedBooks: { type: Array, default: () => [] },
});

const page = usePage();
const selectedBook = ref(null);
const confirmBorrowBook = ref(null);
const requestError = ref('');
const isRequesting = ref(false);
const limitReached = computed(() => props.capacityUsed >= props.settings.borrowingLimit);
const progressPercent = computed(() => Math.min(100, Math.round((props.capacityUsed / props.settings.borrowingLimit) * 100)));
const bookGroups = computed(() => [
    { title: 'Recommended Books', books: props.recommendedBooks, detail: 'author' },
    { title: 'Recently Added Books', books: props.recentlyAddedBooks, detail: 'category' },
]);

const disabledReason = (book) => {
    if (!book) return '';
    if (props.activeBookIds.includes(book.id)) return 'You already have an active borrowing for this book.';
    if (props.requestedBookIds.includes(book.id)) return 'You already have a pending request for this book.';
    if (limitReached.value) return `You have reached the maximum borrowing limit of ${props.settings.borrowingLimit} books.`;
    if (book.availableCopies < 1) return 'No copies are currently available.';

    return '';
};

const canBorrowBook = (book) => Boolean(book) && !disabledReason(book);
const formatPeso = (amount) => `₱${Number(amount || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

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

useInertiaPolling([
    'summary',
    'capacityUsed',
    'remainingCapacity',
    'activeBookIds',
    'requestedBookIds',
    'recentBorrowings',
    'recentRequests',
    'recentReturnRequests',
    'recommendedBooks',
    'recentlyAddedBooks',
]);
</script>

<template>
    <Head title="Borrower Dashboard" />
    <BorrowerLayout title="Dashboard">
        <div class="space-y-6">
            <div v-if="page.props.flash?.status" role="status" class="rounded-xl border border-[#40916C]/30 bg-white px-4 py-3 text-sm font-medium text-[#1B4332]">{{ page.props.flash.status }}</div>
            <div v-if="requestError || page.props.errors?.book_id" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ requestError || page.props.errors?.book_id }}</div>

            <section class="rounded-2xl bg-[#1B4332] p-6 text-white shadow-sm sm:p-8">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-[#D8F3DC]">Libra Desk · Your Gateway to Knowledge</p>
                        <h2 class="mt-1 font-serif text-2xl font-semibold sm:text-3xl">Welcome back, {{ borrower.name }}</h2>
                        <p class="mt-1.5 max-w-xl text-sm text-[#D8F3DC]/85">Explore the collection, track active borrowings, and manage your library requests.</p>
                    </div>
                    <Link href="/borrower_dashboard/catalog" class="inline-flex w-fit items-center gap-2 rounded-xl bg-[#D8F3DC] px-4 py-2.5 text-sm font-semibold text-[#1B4332] shadow-xs transition hover:bg-white">
                        <BookOpen class="h-4 w-4" /><span>Browse Books</span><ArrowRight class="h-4 w-4" />
                    </Link>
                </div>
            </section>

            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <SummaryCard label="Borrowed Books" :value="summary.borrowedBooks"><template #icon><BookCopy class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Pending Requests" :value="summary.pendingRequests" tone="warning"><template #icon><Clock class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Returned Books" :value="summary.returnedBooks"><template #icon><BookCheck class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Overdue Books" :value="summary.overdueBooks" :tone="summary.overdueBooks > 0 ? 'danger' : 'default'"><template #icon><AlertTriangle class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Unpaid Fines" :value="formatPeso(summary.unpaidFines)" :tone="summary.unpaidFines > 0 ? 'danger' : 'default'"><template #icon><Receipt class="h-4 w-4" /></template></SummaryCard>
            </section>

            <section class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs sm:p-6">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="font-serif text-base font-semibold text-[#1F2937]">Borrowing Limit</h3>
                        <p class="text-xs text-gray-500">Active borrowings and pending/approved requests count toward your limit.</p>
                    </div>
                    <span class="text-sm font-semibold text-[#1B4332]">{{ capacityUsed }} / {{ settings.borrowingLimit }} used <span class="font-normal text-gray-500">({{ remainingCapacity }} remaining)</span></span>
                </div>
                <div class="mt-3 h-2.5 w-full overflow-hidden rounded-full bg-stone-100">
                    <div class="h-full rounded-full transition-all duration-300" :class="limitReached ? 'bg-red-600' : 'bg-[#40916C]'" :style="{ width: `${progressPercent}%` }" />
                </div>
                <p v-if="limitReached" class="mt-2.5 flex items-center gap-1.5 text-xs font-medium text-red-600"><AlertTriangle class="h-3.5 w-3.5" /><span>Borrowing limit reached. Return a book or cancel a pending request to borrow more.</span></p>
            </section>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <section class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs sm:p-6">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="font-serif text-base font-semibold text-[#1F2937]">Upcoming Due Dates</h3>
                        <Link href="/borrower_dashboard/borrowings" class="text-xs font-semibold text-[#40916C] hover:text-[#1B4332]">View All</Link>
                    </div>
                    <div v-if="recentBorrowings.length" class="space-y-3">
                        <div v-for="item in recentBorrowings" :key="item.id" class="flex items-center justify-between gap-3 rounded-xl border border-stone-100 bg-[#F8F5EE]/60 p-3.5">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-[#1F2937]">{{ item.bookTitle }}</p>
                                <p class="text-xs text-gray-500">Due {{ item.dueDate }} · <span :class="item.remainingDays < 0 ? 'font-semibold text-red-600' : 'text-gray-600'">{{ item.remainingDays < 0 ? `${Math.abs(item.remainingDays)}d overdue` : `${item.remainingDays}d left` }}</span></p>
                            </div>
                            <StatusBadge :status="item.status" />
                        </div>
                    </div>
                    <EmptyState v-else title="No active borrowings" description="Books released by the librarian will appear here." />
                </section>

                <section class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs sm:p-6">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="font-serif text-base font-semibold text-[#1F2937]">Recent Requests</h3>
                        <Link href="/borrower_dashboard/requests" class="text-xs font-semibold text-[#40916C] hover:text-[#1B4332]">View All</Link>
                    </div>
                    <div v-if="recentRequests.length" class="space-y-3">
                        <div v-for="item in recentRequests" :key="item.id" class="flex items-center justify-between gap-3 rounded-xl border border-stone-100 bg-[#F8F5EE]/60 p-3.5">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-[#1F2937]">{{ item.bookTitle }}</p>
                                <p class="text-xs text-gray-500">{{ item.requestId }} · {{ item.requestDate }}</p>
                            </div>
                            <StatusBadge :status="item.status" />
                        </div>
                    </div>
                    <EmptyState v-else title="No borrowing requests yet" />
                </section>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <section v-for="group in bookGroups" :key="group.title" class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs sm:p-6">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="font-serif text-base font-semibold text-[#1F2937]">{{ group.title }}</h3>
                        <Link href="/borrower_dashboard/catalog" class="text-xs font-semibold text-[#40916C] hover:text-[#1B4332]">Browse Catalog</Link>
                    </div>
                    <div v-if="group.books.length" class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <button v-for="book in group.books" :key="book.id" type="button" @click="selectedBook = book" class="rounded-xl border border-stone-200/80 bg-[#F8F5EE]/50 p-3.5 text-left transition hover:border-[#40916C]">
                            <div class="mb-3 flex h-24 w-full items-center justify-center overflow-hidden rounded-lg bg-white">
                                <img v-if="book.coverImageUrl" :src="book.coverImageUrl" :alt="`${book.title} cover`" class="h-full w-full object-contain" />
                                <BookOpen v-else class="h-6 w-6 text-[#40916C]" />
                            </div>
                            <p class="line-clamp-1 text-xs font-semibold text-[#1F2937]">{{ book.title }}</p>
                            <p class="line-clamp-1 text-[11px] text-gray-500">{{ book[group.detail] }}</p>
                            <div class="mt-2"><StatusBadge :status="book.availableCopies > 0 ? 'Available' : 'Unavailable'" /></div>
                        </button>
                    </div>
                    <EmptyState v-else :title="group.title === 'Recommended Books' ? 'No books available to recommend' : 'No recently added books'" />
                </section>
            </div>

            <section class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs sm:p-6">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="font-serif text-base font-semibold text-[#1F2937]">Recent Return Requests</h3>
                    <Link href="/borrower_dashboard/returns" class="text-xs font-semibold text-[#40916C]">View All</Link>
                </div>
                <div v-if="recentReturnRequests.length" class="space-y-2.5">
                    <div v-for="item in recentReturnRequests" :key="item.id" class="flex items-center justify-between gap-3 rounded-xl border border-stone-100 bg-[#F8F5EE]/60 p-3 text-xs">
                        <div><p class="font-semibold text-[#1F2937]">{{ item.bookTitle }}</p><p class="text-gray-500">{{ item.returnId }} · {{ item.requestDate }}</p></div>
                        <StatusBadge :status="item.status" />
                    </div>
                </div>
                <p v-else class="py-4 text-sm text-gray-500">No return requests submitted.</p>
            </section>
        </div>

        <BookDetailsModal
            :book="selectedBook"
            :can-borrow="canBorrowBook(selectedBook)"
            :disabled-reason="disabledReason(selectedBook)"
            @close="selectedBook = null"
            @borrow="(book) => { requestError = ''; confirmBorrowBook = book; }"
        />
        <ConfirmModal
            :open="!!confirmBorrowBook"
            title="Submit borrowing request?"
            :record-name="confirmBorrowBook?.title"
            description="Send this request to the library. It will require approval before the book is released."
            confirm-label="Submit Request"
            variant="success"
            :loading="isRequesting"
            :error="requestError"
            @close="confirmBorrowBook = null"
            @confirm="submitRequest"
        />
    </BorrowerLayout>
</template>
