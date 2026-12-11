<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { daysBetweenToday, formatPeso, useAdminPrototype } from '@/Stores/borrowerPrototypeStore';
import { Search } from 'lucide-vue-next';

defineProps({ prototypeMode: { type: Boolean, default: false } });

const { state, confirmReturnRequest, rejectReturnRequest } = useAdminPrototype();

const search = ref('');
const statusFilter = ref('All');
const detailItem = ref(null);
const rejectTarget = ref(null);
const rejectReason = ref('');

const enriched = computed(() =>
    state.returnRequests
        .filter((r) => {
            const q = search.value.trim().toLowerCase();
            const matchQ = !q || r.id.toLowerCase().includes(q) || r.borrowerName.toLowerCase().includes(q) || r.bookTitle.toLowerCase().includes(q);
            const matchS = statusFilter.value === 'All' || r.status === statusFilter.value;
            return matchQ && matchS;
        })
        .map((r) => {
            const remaining = r.dueDate ? daysBetweenToday(r.dueDate) : 0;
            const overdueDays = remaining < 0 ? Math.abs(remaining) : 0;
            return {
                ...r,
                overdueDays,
                estimatedFine: overdueDays * state.librarySettings.overdueFineRatePerDay,
            };
        })
);

const confirmReject = () => {
    rejectReturnRequest(rejectTarget.value.id, rejectReason.value);
    rejectTarget.value = null;
    rejectReason.value = '';
};
</script>

<template>
    <Head title="Return Requests" />

    <AdminLayout title="Return Requests" :prototype-mode="prototypeMode">
        <div class="space-y-5">
            <div class="flex flex-col sm:flex-row gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input v-model="search" type="text" placeholder="Search return ID, borrower, book..." class="w-full rounded-xl border border-stone-200 pl-9 pr-3 py-2 text-sm" />
                </div>
                <select v-model="statusFilter" class="rounded-xl border border-stone-200 px-3 py-2 text-sm">
                    <option value="All">All Statuses</option>
                    <option value="Pending">Pending</option>
                    <option value="Confirmed">Confirmed</option>
                    <option value="Rejected">Rejected</option>
                </select>
            </div>

            <EmptyState v-if="enriched.length === 0" title="No return requests found" />

            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Return ID</th>
                            <th class="px-4 py-3">Borrower</th>
                            <th class="px-4 py-3">Book Title</th>
                            <th class="px-4 py-3">Request Date</th>
                            <th class="px-4 py-3">Overdue</th>
                            <th class="px-4 py-3">Est. Fine</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="ret in enriched" :key="ret.id">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-[#1B4332]">{{ ret.id }}</td>
                            <td class="px-4 py-3 text-xs">{{ ret.borrowerName }}</td>
                            <td class="px-4 py-3 text-xs font-medium">{{ ret.bookTitle }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ ret.requestDate }}</td>
                            <td class="px-4 py-3 text-xs">{{ ret.overdueDays }}d</td>
                            <td class="px-4 py-3 text-xs font-semibold">{{ formatPeso(ret.estimatedFine) }}</td>
                            <td class="px-4 py-3"><StatusBadge :status="ret.status" /></td>
                            <td class="px-4 py-3 text-right space-x-1.5">
                                <button type="button" @click="detailItem = ret" class="rounded-lg border border-stone-200 px-2 py-1 text-xs font-semibold">View</button>
                                <button v-if="ret.status === 'Pending'" type="button" @click="confirmReturnRequest(ret.id)" class="rounded-lg bg-[#1B4332] px-2 py-1 text-xs font-semibold text-white">Confirm Return</button>
                                <button v-if="ret.status === 'Pending'" type="button" @click="rejectTarget = ret" class="rounded-lg bg-red-600 px-2 py-1 text-xs font-semibold text-white">Reject</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <ConfirmModal :open="!!detailItem" :title="`Return ${detailItem?.id}`" :message="`${detailItem?.borrowerName} — ${detailItem?.bookTitle} (${detailItem?.status}). ${detailItem?.notes || ''}`" confirm-label="Close" @close="detailItem = null" @confirm="detailItem = null" />

        <div v-if="rejectTarget" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="font-serif text-lg font-semibold">Reject Return {{ rejectTarget.id }}</h3>
                <textarea v-model="rejectReason" rows="3" placeholder="Enter rejection reason..." class="mt-3 w-full rounded-xl border border-stone-200 p-3 text-sm" />
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" @click="rejectTarget = null" class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-semibold">Cancel</button>
                    <button type="button" @click="confirmReject" class="rounded-xl bg-red-600 px-4 py-2 text-xs font-semibold text-white">Reject</button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
