<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import SummaryCard from '@/Components/Borrower/SummaryCard.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useAdminPrototype } from '@/Stores/borrowerPrototypeStore';
import { AlertTriangle, Bell, BookCopy, Clock, Search } from 'lucide-vue-next';

defineProps({ prototypeMode: { type: Boolean, default: false } });

const { allComputedBorrowings, sendBorrowingReminder } = useAdminPrototype();

const search = ref('');
const statusFilter = ref('All');
const dateFilter = ref('');
const detailItem = ref(null);

const summary = computed(() => ({
    active: allComputedBorrowings.value.length,
    dueToday: allComputedBorrowings.value.filter((b) => b.status === 'Due Today').length,
    dueSoon: allComputedBorrowings.value.filter((b) => b.status === 'Due Soon').length,
    overdue: allComputedBorrowings.value.filter((b) => b.status === 'Overdue').length,
}));

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    return allComputedBorrowings.value.filter((b) => {
        const matchQ = !q || b.id.toLowerCase().includes(q) || b.borrowerName.toLowerCase().includes(q) || b.bookTitle.toLowerCase().includes(q);
        const matchS = statusFilter.value === 'All' || b.status === statusFilter.value;
        const matchD = !dateFilter.value || b.dueDate >= dateFilter.value;
        return matchQ && matchS && matchD;
    });
});
</script>

<template>
    <Head title="Active Borrowings" />

    <AdminLayout title="Active Borrowings" :prototype-mode="prototypeMode">
        <div class="space-y-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <SummaryCard label="Active Borrowings" :value="summary.active"><template #icon><BookCopy class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Due Today" :value="summary.dueToday" tone="warning"><template #icon><Clock class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Due Soon" :value="summary.dueSoon" tone="warning"><template #icon><Clock class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Overdue" :value="summary.overdue" :tone="summary.overdue > 0 ? 'danger' : 'default'"><template #icon><AlertTriangle class="h-4 w-4" /></template></SummaryCard>
            </div>

            <div class="flex flex-col sm:flex-row gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input v-model="search" type="text" placeholder="Search transaction, borrower, book..." class="w-full rounded-xl border border-stone-200 pl-9 pr-3 py-2 text-sm" />
                </div>
                <select v-model="statusFilter" class="rounded-xl border border-stone-200 px-3 py-2 text-sm">
                    <option value="All">All Statuses</option>
                    <option value="Borrowed">Borrowed</option>
                    <option value="Due Soon">Due Soon</option>
                    <option value="Due Today">Due Today</option>
                    <option value="Overdue">Overdue</option>
                    <option value="Return Pending">Return Pending</option>
                </select>
                <input v-model="dateFilter" type="date" class="rounded-xl border border-stone-200 px-3 py-2 text-sm" />
            </div>

            <EmptyState v-if="filtered.length === 0" title="No active borrowings found" />

            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Transaction ID</th>
                            <th class="px-4 py-3">Borrower</th>
                            <th class="px-4 py-3">Book Title</th>
                            <th class="px-4 py-3">Borrowed</th>
                            <th class="px-4 py-3">Due</th>
                            <th class="px-4 py-3">Remaining</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="b in filtered" :key="b.id">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-[#1B4332]">{{ b.id }}</td>
                            <td class="px-4 py-3 text-xs">{{ b.borrowerName }}</td>
                            <td class="px-4 py-3 text-xs font-medium">{{ b.bookTitle }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ b.borrowedDate }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ b.dueDate }}</td>
                            <td class="px-4 py-3 text-xs font-semibold" :class="b.remainingDays < 0 ? 'text-red-600' : 'text-[#1B4332]'">
                                {{ b.remainingDays < 0 ? `${Math.abs(b.remainingDays)}d overdue` : `${b.remainingDays}d` }}
                            </td>
                            <td class="px-4 py-3"><StatusBadge :status="b.status" /></td>
                            <td class="px-4 py-3 text-right space-x-1.5">
                                <button type="button" @click="detailItem = b" class="rounded-lg border border-stone-200 px-2 py-1 text-xs font-semibold">View</button>
                                <button type="button" @click="sendBorrowingReminder(b)" class="inline-flex items-center gap-1 rounded-lg bg-[#1B4332] px-2 py-1 text-xs font-semibold text-white">
                                    <Bell class="h-3 w-3" /> Remind
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <ConfirmModal :open="!!detailItem" :title="`Transaction ${detailItem?.id}`" :message="`${detailItem?.borrowerName} borrowed '${detailItem?.bookTitle}' on ${detailItem?.borrowedDate} (Due: ${detailItem?.dueDate}).`" confirm-label="Close" @close="detailItem = null" @confirm="detailItem = null" />
    </AdminLayout>
</template>
