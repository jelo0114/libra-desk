<script setup>
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useInertiaPolling } from '@/Composables/useInertiaPolling';
import { Search } from 'lucide-vue-next';

const props = defineProps({ requests: { type: Array, default: () => [] } });
const page = usePage();
const search = ref('');
const statusFilter = ref('All');
const detailItem = ref(null);
const cancelTarget = ref(null);
const requestError = ref('');
const isCancelling = ref(false);

const filteredRequests = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.requests.filter((item) => {
        const matchesSearch = !query
            || item.requestId.toLowerCase().includes(query)
            || item.bookTitle.toLowerCase().includes(query);
        const matchesStatus = statusFilter.value === 'All' || item.status === statusFilter.value;

        return matchesSearch && matchesStatus;
    });
});

const cancelRequest = () => {
    if (!cancelTarget.value || isCancelling.value) return;

    isCancelling.value = true;
    requestError.value = '';
    router.delete(`/borrower_dashboard/requests/${cancelTarget.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            cancelTarget.value = null;
        },
        onError: (errors) => {
            requestError.value = Object.values(errors)[0] || 'Unable to cancel this request.';
        },
        onFinish: () => {
            isCancelling.value = false;
        },
    });
};

useInertiaPolling(['requests'], { enabled: () => !isCancelling.value });
</script>

<template>
    <Head title="My Requests" />
    <BorrowerLayout title="My Requests">
        <div class="space-y-5">
            <div v-if="page.props.flash?.status" role="status" class="rounded-xl border border-[#40916C]/30 bg-white px-4 py-3 text-sm font-medium text-[#1B4332]">{{ page.props.flash.status }}</div>
            <div v-if="requestError || page.props.errors?.request" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ requestError || page.props.errors?.request }}</div>

            <div class="flex flex-col gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs sm:flex-row">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input v-model="search" type="search" placeholder="Search by Request ID or Book Title..." class="w-full rounded-xl border border-stone-200 py-2 pl-10 pr-4 text-sm" />
                </div>
                <select v-model="statusFilter" aria-label="Filter by request status" class="rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm">
                    <option value="All">All Statuses</option>
                    <option v-for="status in ['Pending', 'Approved', 'Released', 'Rejected', 'Cancelled']" :key="status" :value="status">{{ status }}</option>
                </select>
            </div>

            <EmptyState v-if="filteredRequests.length === 0" title="No borrowing requests found" />
            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full min-w-[700px] text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr><th class="px-5 py-3.5">Request ID</th><th class="px-5 py-3.5">Book Title</th><th class="px-5 py-3.5">Request Date</th><th class="px-5 py-3.5">Status</th><th class="px-5 py-3.5 text-right">Action</th></tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="item in filteredRequests" :key="item.id" class="hover:bg-[#F8F5EE]/40">
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-[#1B4332]">{{ item.requestId }}</td>
                            <td class="px-5 py-3.5 font-medium text-[#1F2937]">{{ item.bookTitle }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">{{ item.requestDate }}</td>
                            <td class="px-5 py-3.5"><StatusBadge :status="item.status" /></td>
                            <td class="space-x-2 px-5 py-3.5 text-right">
                                <button type="button" @click="detailItem = item" class="rounded-lg border border-stone-200 px-2.5 py-1 text-xs font-semibold hover:bg-stone-50">View Details</button>
                                <button v-if="['Pending', 'Approved'].includes(item.status)" type="button" @click="cancelTarget = item; requestError = ''" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700 hover:bg-red-100">Cancel</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-if="detailItem" class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F172A]/50 p-4" role="dialog" aria-modal="true" @click.self="detailItem = null">
            <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div><p class="text-xs font-semibold text-[#2563EB]">{{ detailItem.requestId }}</p><h2 class="mt-1 font-serif text-lg font-semibold text-[#0F172A]">Borrowing Request Details</h2></div>
                    <button type="button" @click="detailItem = null" class="rounded-lg p-2 text-gray-400 hover:bg-slate-100" aria-label="Close details">×</button>
                </div>
                <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-[150px_1fr]">
                    <img v-if="detailItem.coverImageUrl" :src="detailItem.coverImageUrl" alt="" class="h-52 w-full rounded-xl object-cover" />
                    <div v-else class="flex h-52 items-center justify-center rounded-xl bg-slate-100 text-xs font-semibold text-slate-400">No Cover</div>
                    <div class="space-y-3">
                        <div><h3 class="text-xl font-bold text-[#0F172A]">{{ detailItem.bookTitle }}</h3><p class="text-sm text-gray-500">{{ detailItem.bookAuthor || 'Unknown author' }}</p></div>
                        <StatusBadge :status="detailItem.status" />
                        <dl class="grid grid-cols-2 gap-3 text-xs">
                            <div><dt class="text-gray-500">ISBN</dt><dd class="font-mono font-semibold">{{ detailItem.bookIsbn || '—' }}</dd></div>
                            <div><dt class="text-gray-500">Category</dt><dd class="font-semibold">{{ detailItem.bookCategory || '—' }}</dd></div>
                            <div><dt class="text-gray-500">Request Date</dt><dd class="font-semibold">{{ detailItem.requestDate || '—' }}</dd></div>
                            <div><dt class="text-gray-500">Requested Borrowing Date</dt><dd class="font-semibold">{{ detailItem.requestedBorrowingDate || 'Not specified' }}</dd></div>
                        </dl>
                    </div>
                </div>
                <div class="space-y-3 border-t border-slate-100 px-5 py-4 text-sm">
                    <div><p class="text-xs font-semibold text-gray-500">Additional Information</p><p class="mt-1 text-sm text-[#1F2937]">{{ detailItem.notes || 'No additional information.' }}</p></div>
                    <div v-if="detailItem.rejectionReason" class="rounded-xl border border-red-200 bg-red-50 p-3"><p class="text-xs font-semibold text-red-700">Rejection Reason</p><p class="mt-1 text-sm text-red-700">{{ detailItem.rejectionReason }}</p></div>
                </div>
            </div>
        </div>
        <ConfirmModal
            :open="!!cancelTarget"
            title="Cancel borrowing request?"
            :record-name="cancelTarget?.requestId"
            :description="`Cancel your request for '${cancelTarget?.bookTitle}'? This cannot be undone.`"
            confirm-label="Cancel Request"
            variant="destructive"
            :loading="isCancelling"
            :error="requestError"
            @close="cancelTarget = null"
            @confirm="cancelRequest"
        />
    </BorrowerLayout>
</template>
