<script setup>
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';
import SummaryCard from '@/Components/Borrower/SummaryCard.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import BookDetailsModal from '@/Components/Borrower/BookDetailsModal.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import { formatPeso, useBorrowerPrototype } from '@/Stores/borrowerPrototypeStore';
import {
    AlertTriangle,
    ArrowRight,
    Bell,
    BookCheck,
    BookCopy,
    BookOpen,
    Clock,
    Receipt,
} from 'lucide-vue-next';

const props = defineProps({
    borrower: { type: Object, default: null },
    prototypeMode: { type: Boolean, default: false },
});

const page = usePage();
const {
    state,
    computedBorrowings,
    borrowCapacityUsed,
    remainingCapacity,
    limitReached,
    summaryStats,
    hasActiveBookTransaction,
    requestToBorrow,
} = useBorrowerPrototype();

const basePrefix = computed(() =>
    props.prototypeMode || page.url.startsWith('/prototype/borrower_dashboard')
        ? '/prototype/borrower_dashboard'
        : '/borrower_dashboard'
);

const greetingName = computed(
    () => props.borrower?.name || state.borrowerProfile.name
);

const progressPercent = computed(() =>
    Math.min(100, Math.round((borrowCapacityUsed.value / state.librarySettings.maxBorrowLimit) * 100))
);

const recommendedBooks = computed(() => state.books.filter((b) => b.isRecommended).slice(0, 3));
const recentlyAddedBooks = computed(() => state.books.filter((b) => b.isRecentlyAdded).slice(0, 3));

const selectedBook = ref(null);
const confirmBorrowBook = ref(null);

const canBorrowBook = (book) =>
    book && book.availableCopies > 0 && !limitReached.value && !hasActiveBookTransaction(book.id);

const disabledReason = (book) => {
    if (!book) return '';
    if (book.availableCopies <= 0) return 'All copies are currently checked out.';
    if (hasActiveBookTransaction(book.id)) return 'You already have an active request or borrowing for this title.';
    if (limitReached.value) return 'You have reached the maximum borrowing limit of 3 books.';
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
    <Head title="Borrower Dashboard" />

    <BorrowerLayout title="Dashboard" :prototype-mode="prototypeMode">
        <div class="space-y-6">
            <!-- Welcome Banner -->
            <section class="rounded-2xl bg-[#1B4332] p-6 sm:p-8 text-white shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-[#D8F3DC]">
                            Libra Desk &middot; Your Gateway to Knowledge
                        </p>
                        <h2 class="mt-1 font-serif text-2xl sm:text-3xl font-semibold">
                            Welcome back, {{ greetingName }}
                        </h2>
                        <p class="mt-1.5 max-w-xl text-sm text-[#D8F3DC]/85">
                            Explore the academic collection, track your active borrowings, and manage your library requests in one place.
                        </p>
                    </div>
                    <Link
                        :href="`${basePrefix}/catalog`"
                        class="inline-flex w-fit items-center gap-2 rounded-xl bg-[#D8F3DC] px-4 py-2.5 text-sm font-semibold text-[#1B4332] shadow-xs transition hover:bg-white"
                    >
                        <BookOpen class="h-4 w-4" />
                        <span>Browse Books</span>
                        <ArrowRight class="h-4 w-4" />
                    </Link>
                </div>
            </section>

            <!-- Five Summary Cards -->
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <SummaryCard label="Borrowed Books" :value="summaryStats.borrowedBooks">
                    <template #icon><BookCopy class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard label="Pending Requests" :value="summaryStats.pendingRequests" tone="warning">
                    <template #icon><Clock class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard label="Returned Books" :value="summaryStats.returnedBooks">
                    <template #icon><BookCheck class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard label="Overdue Books" :value="summaryStats.overdueBooks" :tone="summaryStats.overdueBooks > 0 ? 'danger' : 'default'">
                    <template #icon><AlertTriangle class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard label="Unpaid Fines" :value="formatPeso(summaryStats.unpaidFines)" :tone="summaryStats.unpaidFines > 0 ? 'danger' : 'default'">
                    <template #icon><Receipt class="h-4 w-4" /></template>
                </SummaryCard>
            </section>

            <!-- Borrowing Limit -->
            <section class="rounded-2xl border border-stone-200/80 bg-white p-5 sm:p-6 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h3 class="font-serif text-base font-semibold text-[#1F2937]">
                            Borrowing Limit
                        </h3>
                        <p class="text-xs text-gray-500">
                            Active borrowings plus pending/approved requests count toward your 3-book limit.
                        </p>
                    </div>
                    <span class="text-sm font-semibold text-[#1B4332]">
                        {{ borrowCapacityUsed }} / {{ state.librarySettings.maxBorrowLimit }} used
                        <span class="text-gray-500 font-normal">({{ remainingCapacity }} remaining)</span>
                    </span>
                </div>

                <div class="mt-3 h-2.5 w-full overflow-hidden rounded-full bg-stone-100">
                    <div
                        class="h-full rounded-full transition-all duration-300"
                        :class="limitReached ? 'bg-red-600' : 'bg-[#40916C]'"
                        :style="{ width: `${progressPercent}%` }"
                    />
                </div>

                <p v-if="limitReached" class="mt-2.5 flex items-center gap-1.5 text-xs font-medium text-red-600">
                    <AlertTriangle class="h-3.5 w-3.5" />
                    <span>Borrowing limit reached. Return a book or cancel a pending request to borrow more.</span>
                </p>
            </section>

            <!-- Upcoming Due Dates & Current Borrowings -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <section class="rounded-2xl border border-stone-200/80 bg-white p-5 sm:p-6 shadow-xs">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-serif text-base font-semibold text-[#1F2937]">Upcoming Due Dates</h3>
                        <Link :href="`${basePrefix}/borrowings`" class="text-xs font-semibold text-[#40916C] hover:text-[#1B4332]">
                            View All
                        </Link>
                    </div>

                    <div class="space-y-3">
                        <div
                            v-for="item in computedBorrowings"
                            :key="item.id"
                            class="flex items-center justify-between gap-3 rounded-xl border border-stone-100 bg-[#F8F5EE]/60 p-3.5"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="flex h-10 w-8 shrink-0 items-center justify-center rounded-md bg-[#1B4332] text-[#D8F3DC]">
                                    <BookOpen class="h-4 w-4" />
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-[#1F2937]">{{ item.bookTitle }}</p>
                                    <p class="text-xs text-gray-500">
                                        Due {{ item.dueDate }} &middot;
                                        <span :class="item.remainingDays < 0 ? 'text-red-600 font-semibold' : 'text-gray-600'">
                                            {{ item.remainingDays < 0 ? `${Math.abs(item.remainingDays)}d overdue` : `${item.remainingDays}d left` }}
                                        </span>
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <StatusBadge :status="item.status" />
                                <Link
                                    :href="`${basePrefix}/borrowings`"
                                    class="rounded-lg border border-stone-200 bg-white px-2.5 py-1 text-xs font-semibold text-[#1B4332] hover:border-[#40916C]"
                                >
                                    Details
                                </Link>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Recent Requests & Notifications -->
                <section class="rounded-2xl border border-stone-200/80 bg-white p-5 sm:p-6 shadow-xs">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-serif text-base font-semibold text-[#1F2937]">Recent Requests</h3>
                        <Link :href="`${basePrefix}/requests`" class="text-xs font-semibold text-[#40916C] hover:text-[#1B4332]">
                            View All
                        </Link>
                    </div>

                    <div class="space-y-3">
                        <div
                            v-for="req in state.borrowingRequests.slice(0, 3)"
                            :key="req.id"
                            class="flex items-center justify-between gap-3 rounded-xl border border-stone-100 bg-[#F8F5EE]/60 p-3.5"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-[#1F2937]">{{ req.bookTitle }}</p>
                                <p class="text-xs text-gray-500">{{ req.id }} &middot; {{ req.requestDate }}</p>
                            </div>
                            <StatusBadge :status="req.status" />
                        </div>
                    </div>
                </section>
            </div>

            <!-- Recommended & Recently Added Books -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <section class="rounded-2xl border border-stone-200/80 bg-white p-5 sm:p-6 shadow-xs">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-serif text-base font-semibold text-[#1F2937]">Recommended Books</h3>
                        <Link :href="`${basePrefix}/catalog`" class="text-xs font-semibold text-[#40916C] hover:text-[#1B4332]">
                            Browse Catalog
                        </Link>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <button
                            v-for="book in recommendedBooks"
                            :key="book.id"
                            type="button"
                            @click="selectedBook = book"
                            class="text-left rounded-xl border border-stone-200/80 bg-[#F8F5EE]/50 p-3.5 hover:border-[#40916C] transition"
                        >
                            <div
                                class="flex h-16 w-full items-center justify-center rounded-lg text-white mb-3"
                                :style="{ backgroundColor: book.coverColor }"
                            >
                                <BookOpen class="h-6 w-6" />
                            </div>
                            <p class="line-clamp-1 text-xs font-semibold text-[#1F2937]">{{ book.title }}</p>
                            <p class="line-clamp-1 text-[11px] text-gray-500">{{ book.author }}</p>
                            <div class="mt-2">
                                <StatusBadge :status="book.availableCopies > 0 ? 'Available' : 'Unavailable'" />
                            </div>
                        </button>
                    </div>
                </section>

                <section class="rounded-2xl border border-stone-200/80 bg-white p-5 sm:p-6 shadow-xs">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-serif text-base font-semibold text-[#1F2937]">Recently Added Books</h3>
                        <Link :href="`${basePrefix}/catalog`" class="text-xs font-semibold text-[#40916C] hover:text-[#1B4332]">
                            Browse Catalog
                        </Link>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <button
                            v-for="book in recentlyAddedBooks"
                            :key="book.id"
                            type="button"
                            @click="selectedBook = book"
                            class="text-left rounded-xl border border-stone-200/80 bg-[#F8F5EE]/50 p-3.5 hover:border-[#40916C] transition"
                        >
                            <div
                                class="flex h-16 w-full items-center justify-center rounded-lg text-white mb-3"
                                :style="{ backgroundColor: book.coverColor }"
                            >
                                <BookOpen class="h-6 w-6" />
                            </div>
                            <p class="line-clamp-1 text-xs font-semibold text-[#1F2937]">{{ book.title }}</p>
                            <p class="line-clamp-1 text-[11px] text-gray-500">{{ book.category }}</p>
                            <div class="mt-2">
                                <StatusBadge :status="book.availableCopies > 0 ? 'Available' : 'Unavailable'" />
                            </div>
                        </button>
                    </div>
                </section>
            </div>

            <!-- Recent Notifications -->
            <section class="rounded-2xl border border-stone-200/80 bg-white p-5 sm:p-6 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-serif text-base font-semibold text-[#1F2937]">Recent Notifications</h3>
                    <Link :href="`${basePrefix}/notifications`" class="text-xs font-semibold text-[#40916C] hover:text-[#1B4332]">
                        View All
                    </Link>
                </div>
                <div class="space-y-2.5">
                    <div
                        v-for="notif in state.notifications.slice(0, 3)"
                        :key="notif.id"
                        class="flex items-start gap-3 rounded-xl border border-stone-100 bg-[#F8F5EE]/60 p-3.5"
                    >
                        <Bell class="mt-0.5 h-4 w-4 shrink-0 text-[#40916C]" />
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold text-[#1F2937]">{{ notif.title }}</p>
                            <p class="text-xs text-gray-600">{{ notif.message }}</p>
                        </div>
                        <span class="text-[11px] text-gray-400 shrink-0">{{ notif.date }}</span>
                    </div>
                </div>
            </section>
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
            :message="`Submit a borrowing request for '${confirmBorrowBook?.title}'? Requests require librarian approval before release.`"
            confirm-label="Submit Request"
            @close="confirmBorrowBook = null"
            @confirm="handleConfirmBorrow"
        />
    </BorrowerLayout>
</template>
