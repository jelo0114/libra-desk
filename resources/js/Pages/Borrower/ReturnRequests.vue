<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useInertiaPolling } from '@/Composables/useInertiaPolling';
import { Search } from 'lucide-vue-next';

const props = defineProps({ returnRequests: { type: Array, default: () => [] } });
const search = ref('');
const statusFilter = ref('All');
const detailItem = ref(null);

const filteredRequests = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.returnRequests.filter((item) => {
        const matchesSearch = !query
            || item.returnId.toLowerCase().includes(query)
            || item.bookTitle.toLowerCase().includes(query);
        const matchesStatus = statusFilter.value === 'All' || item.status === statusFilter.value;

        return matchesSearch && matchesStatus;
    });
});

useInertiaPolling(['returnRequests']);
</script>

<template>
    <Head title="Return Requests" />
    <BorrowerLayout title="Return Requests">
        <div class="space-y-5">
            <div class="flex flex-col gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs sm:flex-row">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input v-model="search" type="search" placeholder="Search return ID or book title..." class="w-full rounded-xl border border-stone-200 py-2 pl-10 pr-4 text-sm" />
                </div>
                <select v-model="statusFilter" aria-label="Filter by return status" class="rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm">
                    <option value="All">All Statuses</option>
                    <option v-for="status in ['Pending', 'Approved', 'Confirmed', 'Rejected']" :key="status" :value="status">{{ status }}</option>
                </select>
            </div>

            <EmptyState v-if="filteredRequests.length === 0" title="No return requests submitted" description="Return requests you submit from My Borrowings will appear here." />
            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full min-w-[750px] text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr><th class="px-5 py-3.5">Return Request</th><th class="px-5 py-3.5">Book Title</th><th class="px-5 py-3.5">Request Date</th><th class="px-5 py-3.5">Status</th><th class="px-5 py-3.5 text-right">Action</th></tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="item in filteredRequests" :key="item.id" class="hover:bg-[#F8F5EE]/40">
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-[#1B4332]">{{ item.returnId }}</td>
                            <td class="px-5 py-3.5 font-medium text-[#1F2937]">{{ item.bookTitle }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">{{ item.requestDate }}</td>
                            <td class="px-5 py-3.5"><StatusBadge :status="item.status" /></td>
                            <td class="px-5 py-3.5 text-right">
                                <button type="button" @click="detailItem = item" class="rounded-lg border border-stone-200 px-2.5 py-1 text-xs font-semibold hover:bg-stone-50">Details</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <ConfirmModal
            :open="!!detailItem"
            :title="`Return Request ${detailItem?.returnId}`"
            :message="`${detailItem?.bookTitle} — Status: ${detailItem?.status}.${detailItem?.notes ? ` Notes: ${detailItem.notes}.` : ''}${detailItem?.conditionNotes ? ` Inspection notes: ${detailItem.conditionNotes}.` : ''}${detailItem?.damageFee > 0 ? ` Damage fee: ₱${Number(detailItem.damageFee).toFixed(2)}.` : ''}${detailItem?.overdueFee > 0 ? ` Overdue fee: ₱${Number(detailItem.overdueFee).toFixed(2)}.` : ''}`"
            confirm-label="Close"
            @close="detailItem = null"
            @confirm="detailItem = null"
        />
    </BorrowerLayout>
</template>
