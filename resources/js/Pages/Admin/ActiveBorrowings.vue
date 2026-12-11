<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import SummaryCard from '@/Components/Borrower/SummaryCard.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useInertiaPolling } from '@/Composables/useInertiaPolling';
import { AlertTriangle, BookCopy, Clock, Search } from 'lucide-vue-next';

const props = defineProps({
    summary: { type: Object, required: true },
    borrowings: { type: Array, required: true },
});

const search = ref('');
const statusFilter = ref('All');
const dueDateFilter = ref('');
const detailBorrowing = ref(null);

const filteredBorrowings = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.borrowings.filter((borrowing) => {
        const matchesSearch = !query
            || borrowing.transactionId.toLowerCase().includes(query)
            || borrowing.borrowerName.toLowerCase().includes(query)
            || borrowing.username.toLowerCase().includes(query)
            || borrowing.bookTitle.toLowerCase().includes(query);
        const matchesStatus = statusFilter.value === 'All' || borrowing.status === statusFilter.value;
        const matchesDate = !dueDateFilter.value || borrowing.dueDate === dueDateFilter.value;

        return matchesSearch && matchesStatus && matchesDate;
    });
});

useInertiaPolling(['summary', 'borrowings']);
</script>

<template>
    <Head title="Active Borrowings" />

    <AdminLayout title="Active Borrowings">
        <div class="space-y-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <SummaryCard label="Active Borrowings" :value="props.summary.active"><template #icon><BookCopy class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Due Today" :value="props.summary.dueToday" tone="warning"><template #icon><Clock class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Due Soon" :value="props.summary.dueSoon" tone="warning"><template #icon><Clock class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Overdue" :value="props.summary.overdue" :tone="props.summary.overdue > 0 ? 'danger' : 'default'"><template #icon><AlertTriangle class="h-4 w-4" /></template></SummaryCard>
            </div>

            <div class="flex flex-col gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs lg:flex-row">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input v-model="search" type="search" placeholder="Search transaction, borrower, username, book..." class="w-full rounded-xl border border-stone-200 py-2 pl-9 pr-3 text-sm" />
                </div>
                <select v-model="statusFilter" aria-label="Filter by borrowing status" class="rounded-xl border border-stone-200 px-3 py-2 text-sm">
                    <option value="All">All Statuses</option>
                    <option value="Borrowed">Borrowed</option>
                    <option value="Due Soon">Due Soon</option>
                    <option value="Due Today">Due Today</option>
                    <option value="Overdue">Overdue</option>
                </select>
                <label class="flex items-center gap-2 rounded-xl border border-stone-200 px-3 py-2 text-xs text-gray-500">
                    Due date
                    <input v-model="dueDateFilter" type="date" class="text-sm text-[#1F2937] outline-none" />
                </label>
            </div>

            <EmptyState v-if="filteredBorrowings.length === 0" title="No active borrowings found" />

            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full min-w-[980px] text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Transaction ID</th>
                            <th class="px-4 py-3">Borrower</th>
                            <th class="px-4 py-3">Book Title</th>
                            <th class="px-4 py-3">Borrowed Date</th>
                            <th class="px-4 py-3">Due Date</th>
                            <th class="px-4 py-3">Remaining Days</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="borrowing in filteredBorrowings" :key="borrowing.id" class="hover:bg-[#F8F5EE]/40">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-[#1B4332]">{{ borrowing.transactionId }}</td>
                            <td class="px-4 py-3">
                                <p class="text-xs font-medium">{{ borrowing.borrowerName }}</p>
                                <p class="text-[11px] text-gray-500">@{{ borrowing.username }} · {{ borrowing.borrowerId || 'No ID' }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs font-medium">{{ borrowing.bookTitle }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ borrowing.borrowedDate }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ borrowing.dueDate }}</td>
                            <td class="px-4 py-3 text-xs font-semibold" :class="borrowing.remainingDays < 0 ? 'text-red-700' : 'text-[#1B4332]'">
                                {{ borrowing.remainingDays < 0 ? `${Math.abs(borrowing.remainingDays)} days overdue` : `${borrowing.remainingDays} days` }}
                            </td>
                            <td class="px-4 py-3"><StatusBadge :status="borrowing.status" /></td>
                            <td class="px-4 py-3 text-right">
                                <button type="button" @click="detailBorrowing = borrowing" class="rounded-lg border border-stone-200 px-2.5 py-1.5 text-xs font-semibold hover:bg-stone-50">
                                    View
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <ConfirmModal
            :open="!!detailBorrowing"
            :title="`Transaction ${detailBorrowing?.transactionId || ''}`"
            :message="`${detailBorrowing?.borrowerName} (@${detailBorrowing?.username}) borrowed '${detailBorrowing?.bookTitle}' on ${detailBorrowing?.borrowedDate}; due ${detailBorrowing?.dueDate}. Status: ${detailBorrowing?.status}.`"
            confirm-label="Close"
            @close="detailBorrowing = null"
            @confirm="detailBorrowing = null"
        />
    </AdminLayout>
</template>
