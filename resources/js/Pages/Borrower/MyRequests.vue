<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useBorrowerPrototype } from '@/Stores/borrowerPrototypeStore';
import { Search } from 'lucide-vue-next';

defineProps({ prototypeMode: { type: Boolean, default: false } });

const { state, cancelBorrowRequest } = useBorrowerPrototype();
const search = ref('');
const statusFilter = ref('All');
const detailItem = ref(null);
const cancelTarget = ref(null);

const filteredRequests = computed(() => {
    const q = search.value.trim().toLowerCase();
    return state.borrowingRequests.filter((r) => {
        const matchesQ = !q || r.bookTitle.toLowerCase().includes(q) || r.id.toLowerCase().includes(q);
        const matchesStatus = statusFilter.value === 'All' || r.status === statusFilter.value;
        return matchesQ && matchesStatus;
    });
});
</script>

<template>
    <Head title="My Requests" />

    <BorrowerLayout title="My Requests" :prototype-mode="prototypeMode">
        <div class="space-y-5">
            <div class="flex flex-col sm:flex-row gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Search by Request ID or Book Title..."
                        class="w-full rounded-xl border border-stone-200 pl-10 pr-4 py-2 text-sm focus:border-[#40916C] focus:outline-none"
                    />
                </div>
                <select
                    v-model="statusFilter"
                    class="rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm focus:border-[#40916C] focus:outline-none"
                >
                    <option value="All">All Statuses</option>
                    <option value="Pending">Pending</option>
                    <option value="Approved">Approved</option>
                    <option value="Rejected">Rejected</option>
                    <option value="Cancelled">Cancelled</option>
                </select>
            </div>

            <EmptyState v-if="filteredRequests.length === 0" title="No borrowing requests found" />

            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-5 py-3.5">Request ID</th>
                            <th class="px-5 py-3.5">Book Title</th>
                            <th class="px-5 py-3.5">Request Date</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="req in filteredRequests" :key="req.id" class="hover:bg-[#F8F5EE]/40">
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-[#1B4332]">{{ req.id }}</td>
                            <td class="px-5 py-3.5 font-medium text-[#1F2937]">{{ req.bookTitle }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">{{ req.requestDate }}</td>
                            <td class="px-5 py-3.5"><StatusBadge :status="req.status" /></td>
                            <td class="px-5 py-3.5 text-right space-x-2">
                                <button
                                    type="button"
                                    @click="detailItem = req"
                                    class="rounded-lg border border-stone-200 px-2.5 py-1 text-xs font-semibold text-[#1F2937] hover:bg-stone-50"
                                >
                                    Details
                                </button>
                                <button
                                    v-if="req.status === 'Pending'"
                                    type="button"
                                    @click="cancelTarget = req"
                                    class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700 hover:bg-red-100"
                                >
                                    Cancel
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <ConfirmModal
            :open="!!detailItem"
            :title="`Request ${detailItem?.id}`"
            :message="`${detailItem?.bookTitle} — Status: ${detailItem?.status}. ${detailItem?.notes || ''}`"
            confirm-label="OK"
            @close="detailItem = null"
            @confirm="detailItem = null"
        />

        <ConfirmModal
            :open="!!cancelTarget"
            title="Cancel Borrowing Request"
            :message="`Are you sure you want to cancel request ${cancelTarget?.id} for '${cancelTarget?.bookTitle}'?`"
            confirm-label="Cancel Request"
            danger
            @close="cancelTarget = null"
            @confirm="cancelBorrowRequest(cancelTarget.id); cancelTarget = null"
        />
    </BorrowerLayout>
</template>
