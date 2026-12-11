<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import SummaryCard from '@/Components/Borrower/SummaryCard.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useAdminPrototype } from '@/Stores/borrowerPrototypeStore';
import { CheckCircle2, ClipboardList, Clock, Search, XCircle } from 'lucide-vue-next';

defineProps({ prototypeMode: { type: Boolean, default: false } });

const { state, borrowerCapacityFor, approveBorrowRequest, rejectBorrowRequest, confirmBookRelease } = useAdminPrototype();

const search = ref('');
const statusFilter = ref('All');
const dateFilter = ref('');
const detailReq = ref(null);
const rejectTarget = ref(null);
const rejectReason = ref('');

const summary = computed(() => ({
    total: state.borrowingRequests.length,
    pending: state.borrowingRequests.filter((r) => r.status === 'Pending').length,
    approved: state.borrowingRequests.filter((r) => r.status === 'Approved').length,
    rejected: state.borrowingRequests.filter((r) => r.status === 'Rejected').length,
}));

const availableForBook = (bookId) => state.books.find((b) => b.id === bookId)?.availableCopies ?? 0;

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    return state.borrowingRequests.filter((r) => {
        const matchQ = !q || r.id.toLowerCase().includes(q) || r.borrowerName.toLowerCase().includes(q) || r.bookTitle.toLowerCase().includes(q);
        const matchS = statusFilter.value === 'All' || r.status === statusFilter.value;
        const matchD = !dateFilter.value || r.requestDate >= dateFilter.value;
        return matchQ && matchS && matchD;
    });
});

const confirmReject = () => {
    rejectBorrowRequest(rejectTarget.value.id, rejectReason.value);
    rejectTarget.value = null;
    rejectReason.value = '';
};
</script>

<template>
    <Head title="Borrowing Requests" />

    <AdminLayout title="Borrowing Requests" :prototype-mode="prototypeMode">
        <div class="space-y-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <SummaryCard label="Total Requests" :value="summary.total"><template #icon><ClipboardList class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Pending" :value="summary.pending" tone="warning"><template #icon><Clock class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Approved" :value="summary.approved"><template #icon><CheckCircle2 class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Rejected" :value="summary.rejected" tone="danger"><template #icon><XCircle class="h-4 w-4" /></template></SummaryCard>
            </div>

            <div class="flex flex-col sm:flex-row gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input v-model="search" type="text" placeholder="Search request ID, borrower, book..." class="w-full rounded-xl border border-stone-200 pl-9 pr-3 py-2 text-sm" />
                </div>
                <select v-model="statusFilter" class="rounded-xl border border-stone-200 px-3 py-2 text-sm">
                    <option value="All">All Statuses</option>
                    <option value="Pending">Pending</option>
                    <option value="Approved">Approved</option>
                    <option value="Released">Released</option>
                    <option value="Rejected">Rejected</option>
                    <option value="Cancelled">Cancelled</option>
                </select>
                <input v-model="dateFilter" type="date" class="rounded-xl border border-stone-200 px-3 py-2 text-sm" />
            </div>

            <EmptyState v-if="filtered.length === 0" title="No borrowing requests found" />

            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Request ID</th>
                            <th class="px-4 py-3">Borrower</th>
                            <th class="px-4 py-3">Book Title</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Avail.</th>
                            <th class="px-4 py-3">Capacity</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="req in filtered" :key="req.id">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-[#1B4332]">{{ req.id }}</td>
                            <td class="px-4 py-3 text-xs">{{ req.borrowerName }}</td>
                            <td class="px-4 py-3 text-xs font-medium">{{ req.bookTitle }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ req.requestDate }}</td>
                            <td class="px-4 py-3 text-xs font-semibold">{{ availableForBook(req.bookId) }}</td>
                            <td class="px-4 py-3 text-xs">{{ borrowerCapacityFor(req.borrowerId) }}/{{ state.librarySettings.maxBorrowLimit }}</td>
                            <td class="px-4 py-3"><StatusBadge :status="req.status" /></td>
                            <td class="px-4 py-3 text-right space-x-1.5">
                                <button type="button" @click="detailReq = req" class="rounded-lg border border-stone-200 px-2 py-1 text-xs font-semibold">View</button>
                                <button v-if="req.status === 'Pending'" type="button" @click="approveBorrowRequest(req.id)" class="rounded-lg bg-[#1B4332] px-2 py-1 text-xs font-semibold text-white">Approve</button>
                                <button v-if="req.status === 'Pending'" type="button" @click="rejectTarget = req" class="rounded-lg bg-red-600 px-2 py-1 text-xs font-semibold text-white">Reject</button>
                                <button v-if="req.status === 'Approved'" type="button" @click="confirmBookRelease(req.id)" class="rounded-lg bg-[#40916C] px-2 py-1 text-xs font-semibold text-white">Confirm Release</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <ConfirmModal :open="!!detailReq" :title="`Request ${detailReq?.id}`" :message="`${detailReq?.borrowerName} — ${detailReq?.bookTitle} (${detailReq?.status}). ${detailReq?.notes || ''}`" confirm-label="Close" @close="detailReq = null" @confirm="detailReq = null" />

        <div v-if="rejectTarget" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="font-serif text-lg font-semibold">Reject Request {{ rejectTarget.id }}</h3>
                <textarea v-model="rejectReason" rows="3" placeholder="Enter rejection reason..." class="mt-3 w-full rounded-xl border border-stone-200 p-3 text-sm" />
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" @click="rejectTarget = null" class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-semibold">Cancel</button>
                    <button type="button" @click="confirmReject" class="rounded-xl bg-red-600 px-4 py-2 text-xs font-semibold text-white">Reject</button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
