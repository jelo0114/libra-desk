<script setup>
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import SummaryCard from '@/Components/Borrower/SummaryCard.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useInertiaPolling } from '@/Composables/useInertiaPolling';
import { CheckCircle2, ClipboardList, Clock, Search, XCircle } from 'lucide-vue-next';

const props = defineProps({
    summary: { type: Object, required: true },
    requests: { type: Array, required: true },
});

const page = usePage();
const search = ref('');
const statusFilter = ref('All');
const dateFilter = ref('');
const detailRequest = ref(null);
const approveTarget = ref(null);
const rejectConfirmOpen = ref(false);
const rejectTarget = ref(null);
const releaseTarget = ref(null);
const rejectReason = ref('');
const rejectError = ref('');
const actionError = ref('');
const processingId = ref(null);

const filteredRequests = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.requests.filter((request) => {
        const matchesSearch = !query
            || request.requestId.toLowerCase().includes(query)
            || request.borrowerName.toLowerCase().includes(query)
            || request.username.toLowerCase().includes(query)
            || request.bookTitle.toLowerCase().includes(query);
        const matchesStatus = statusFilter.value === 'All' || request.status === statusFilter.value;
        const matchesDate = !dateFilter.value || String(request.requestDate || '').slice(0, 10) === dateFilter.value;

        return matchesSearch && matchesStatus && matchesDate;
    });
});

const act = (request, action, data = {}, onError = null, onSuccess = null) => {
    actionError.value = '';
    processingId.value = request.id;
    router.post(`/admin_dashboard/requests/${request.id}/${action}`, data, {
        preserveScroll: true,
        onError: (errors) => {
            if (onError) {
                onError(errors);
            } else {
                actionError.value = Object.values(errors)[0] || 'Unable to process this request.';
            }
        },
        onSuccess: () => {
            if (onSuccess) onSuccess();
        },
        onFinish: () => {
            processingId.value = null;
        },
    });
};

const approve = (request) => {
    actionError.value = '';
    approveTarget.value = request;
};

const confirmApprove = () => {
    if (!approveTarget.value || processingId.value !== null) return;
    act(approveTarget.value, 'approve', {}, null, () => { approveTarget.value = null; });
};

const prepareReject = () => {
    if (!rejectTarget.value || !rejectReason.value.trim()) {
        rejectError.value = 'Enter a rejection reason.';
        return;
    }

    rejectConfirmOpen.value = true;
};

const confirmReject = () => {
    if (!rejectTarget.value || processingId.value !== null) return;
    act(
        rejectTarget.value,
        'reject',
        { reason: rejectReason.value.trim() },
        (errors) => {
            rejectError.value = errors.reason || errors.request || 'Unable to reject this request.';
        },
        () => {
            rejectConfirmOpen.value = false;
            rejectTarget.value = null;
            rejectReason.value = '';
            rejectError.value = '';
        }
    );
};

const confirmRelease = () => {
    if (!releaseTarget.value) return;
    const request = releaseTarget.value;
    act(request, 'release', {}, null, () => {
        releaseTarget.value = null;
    });
};

useInertiaPolling(['summary', 'requests'], {
    enabled: () => processingId.value === null,
});
</script>

<template>
    <Head title="Borrowing Requests" />

    <AdminLayout title="Borrowing Requests">
        <div class="space-y-6">
            <div v-if="page.props.flash?.status" role="status" class="rounded-xl border border-[#40916C]/30 bg-white px-4 py-3 text-sm font-medium text-[#1B4332]">
                {{ page.props.flash.status }}
            </div>
            <div v-if="actionError || page.props.errors?.request" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ actionError || page.props.errors?.request }}
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <SummaryCard label="Total Requests" :value="props.summary.total"><template #icon><ClipboardList class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Pending" :value="props.summary.pending" tone="warning"><template #icon><Clock class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Approved" :value="props.summary.approved"><template #icon><CheckCircle2 class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Rejected" :value="props.summary.rejected" tone="danger"><template #icon><XCircle class="h-4 w-4" /></template></SummaryCard>
            </div>

            <div class="flex flex-col gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs lg:flex-row">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input v-model="search" type="search" placeholder="Search request ID, borrower, username, book..." class="w-full rounded-xl border border-stone-200 py-2 pl-9 pr-3 text-sm" />
                </div>
                <select v-model="statusFilter" aria-label="Filter by request status" class="rounded-xl border border-stone-200 px-3 py-2 text-sm">
                    <option value="All">All Statuses</option>
                    <option value="Pending">Pending</option>
                    <option value="Approved">Approved</option>
                    <option value="Released">Released</option>
                    <option value="Rejected">Rejected</option>
                    <option value="Cancelled">Cancelled</option>
                </select>
                <label class="flex items-center gap-2 rounded-xl border border-stone-200 px-3 py-2 text-xs text-gray-500">
                    Request date
                    <input v-model="dateFilter" type="date" class="text-sm text-[#1F2937] outline-none" />
                </label>
            </div>

            <EmptyState v-if="filteredRequests.length === 0" title="No borrowing requests found" />

            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full min-w-[980px] text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Request ID</th>
                            <th class="px-4 py-3">Borrower</th>
                            <th class="px-4 py-3">Book Title</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Available Copies</th>
                            <th class="px-4 py-3">Capacity</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="request in filteredRequests" :key="request.id" class="hover:bg-[#F8F5EE]/40">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-[#1B4332]">{{ request.requestId }}</td>
                            <td class="px-4 py-3">
                                <p class="text-xs font-medium">{{ request.borrowerName }}</p>
                                <p class="text-[11px] text-gray-500">@{{ request.username }} · {{ request.borrowerId || 'No ID' }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs font-medium">{{ request.bookTitle }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ request.requestDate }}</td>
                            <td class="px-4 py-3 text-xs font-semibold">{{ request.availableCopies }}</td>
                            <td class="px-4 py-3 text-xs">{{ request.activeBorrowings + request.reservedBorrowings }}/{{ request.borrowingLimit }}</td>
                            <td class="px-4 py-3"><StatusBadge :status="request.status" /></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" @click="detailRequest = request" :aria-label="`View ${request.requestId}`" class="rounded-lg border border-stone-200 px-2.5 py-1.5 text-xs font-semibold hover:bg-stone-50">View</button>
                                    <button
                                        v-if="request.status === 'Pending'"
                                        type="button"
                                        :disabled="processingId !== null"
                                        @click="approve(request)"
                                        class="rounded-lg bg-[#1B4332] px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-[#40916C] disabled:opacity-50"
                                    >
                                        Approve
                                    </button>
                                    <button
                                        v-if="request.status === 'Pending' || request.status === 'Approved'"
                                        type="button"
                                        :disabled="processingId !== null"
                                        @click="rejectTarget = request; rejectError = ''; rejectReason = ''"
                                        class="rounded-lg bg-red-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-red-700 disabled:opacity-50"
                                    >
                                        {{ request.status === 'Approved' ? 'Cancel Reservation' : 'Reject' }}
                                    </button>
                                    <button
                                        v-if="request.status === 'Approved'"
                                        type="button"
                                        :disabled="processingId !== null"
                                        @click="releaseTarget = request"
                                        class="rounded-lg bg-[#40916C] px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-[#1B4332] disabled:opacity-50"
                                    >
                                        Confirm Release
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <ConfirmModal
            :open="!!detailRequest"
            :title="`Request ${detailRequest?.requestId || ''}`"
            :message="`${detailRequest?.borrowerName} (@${detailRequest?.username}) requested '${detailRequest?.bookTitle}'. Status: ${detailRequest?.status}. ${detailRequest?.notes || ''} ${detailRequest?.rejectionReason ? `Rejection reason: ${detailRequest.rejectionReason}` : ''}`"
            confirm-label="Close"
            @close="detailRequest = null"
            @confirm="detailRequest = null"
        />
        <ConfirmModal
            :open="!!releaseTarget"
            title="Confirm Book Release"
            :message="`Confirm that '${releaseTarget?.bookTitle}' has been physically released to ${releaseTarget?.borrowerName}? This creates the borrowing transaction without deducting inventory again.`"
            confirm-label="Confirm Release"
            variant="success"
            :loading="processingId !== null"
            :error="actionError"
            @close="releaseTarget = null"
            @confirm="confirmRelease"
        />
        <ConfirmModal
            :open="!!approveTarget"
            title="Approve borrowing request?"
            :record-name="approveTarget?.bookTitle"
            :description="`Approve ${approveTarget?.borrowerName}'s request ${approveTarget?.requestId}? This reserves available copies for the borrower.`"
            confirm-label="Approve Request"
            variant="success"
            :loading="processingId !== null"
            :error="actionError"
            @close="approveTarget = null"
            @confirm="confirmApprove"
        />
        <div v-if="rejectTarget" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <form class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl" @submit.prevent="prepareReject">
                <h3 class="font-serif text-lg font-semibold text-[#1B4332]">{{ rejectTarget.status === 'Approved' ? 'Cancel Reserved Request' : 'Reject Borrowing Request' }}</h3>
                <p class="mt-1 text-xs text-gray-600">{{ rejectTarget.requestId }} · {{ rejectTarget.bookTitle }}</p>
                <label for="request-rejection-reason" class="mt-4 block text-xs font-medium text-gray-700">Reason *</label>
                <textarea id="request-rejection-reason" v-model="rejectReason" required maxlength="2000" rows="4" placeholder="Enter the reason to share with the borrower..." class="mt-1 w-full rounded-xl border border-stone-200 p-3 text-sm focus:border-[#40916C] focus:outline-none" />
                <p v-if="rejectError" role="alert" class="mt-1 text-xs text-red-600">{{ rejectError }}</p>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" @click="rejectTarget = null" class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-semibold">Cancel</button>
                    <button type="submit" :disabled="processingId !== null" class="rounded-xl bg-red-600 px-4 py-2 text-xs font-semibold text-white disabled:opacity-50">Submit</button>
                </div>
            </form>
        </div>
        <ConfirmModal
            :open="rejectConfirmOpen"
            :title="rejectTarget?.status === 'Approved' ? 'Cancel reserved request?' : 'Reject borrowing request?'"
            :record-name="rejectTarget?.requestId"
            :description="`This will notify ${rejectTarget?.borrowerName} that the request was ${rejectTarget?.status === 'Approved' ? 'cancelled' : 'rejected'}. Reason: ${rejectReason}`"
            :confirm-label="rejectTarget?.status === 'Approved' ? 'Cancel Reservation' : 'Reject Request'"
            variant="destructive"
            :loading="processingId !== null"
            :error="rejectError"
            @close="rejectConfirmOpen = false"
            @confirm="confirmReject"
        />
    </AdminLayout>
</template>
