<script setup>
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import SummaryCard from '@/Components/Borrower/SummaryCard.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useInertiaPolling } from '@/Composables/useInertiaPolling';
import { AlertCircle, CheckCircle2, Receipt, Search } from 'lucide-vue-next';

const props = defineProps({
    summary: { type: Object, required: true },
    fines: { type: Array, required: true },
});

const page = usePage();
const search = ref('');
const statusFilter = ref('All');
const typeFilter = ref('All');
const payTarget = ref(null);
const paymentError = ref('');
const processing = ref(false);
const verificationTarget = ref(null);
const rejectionTarget = ref(null);
const rejectionReason = ref('');

const verifyPayment = () => {
    if (!verificationTarget.value) return;
    processing.value = true;
    paymentError.value = '';
    router.post(`/admin_dashboard/fines/${verificationTarget.value.id}/payments/verify`, {}, {
        preserveScroll: true,
        onSuccess: () => { verificationTarget.value = null; },
        onError: (errors) => { paymentError.value = Object.values(errors)[0] || 'Unable to verify payment.'; },
        onFinish: () => { processing.value = false; },
    });
};

const rejectPayment = () => {
    if (!rejectionTarget.value || !rejectionReason.value.trim()) {
        paymentError.value = 'A rejection reason is required.';
        return;
    }
    processing.value = true;
    paymentError.value = '';
    router.post(`/admin_dashboard/fines/${rejectionTarget.value.id}/payments/reject`, { rejection_reason: rejectionReason.value }, {
        preserveScroll: true,
        onSuccess: () => { rejectionTarget.value = null; rejectionReason.value = ''; },
        onError: (errors) => { paymentError.value = Object.values(errors)[0] || 'Unable to reject payment.'; },
        onFinish: () => { processing.value = false; },
    });
};

const filteredFines = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.fines.filter((fine) => {
        const matchesSearch = !query
            || fine.fineId.toLowerCase().includes(query)
            || fine.borrowerName.toLowerCase().includes(query)
            || fine.username.toLowerCase().includes(query)
            || fine.bookTitle.toLowerCase().includes(query)
            || fine.reason.toLowerCase().includes(query);
        const matchesStatus = statusFilter.value === 'All' || fine.status === statusFilter.value;
        const matchesType = typeFilter.value === 'All' || fine.fineType === typeFilter.value;

        return matchesSearch && matchesStatus && matchesType;
    });
});

const formatPeso = (amount) => `₱${Number(amount || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

const recordPayment = () => {
    if (!payTarget.value) return;

    const fine = payTarget.value;
    paymentError.value = '';
    processing.value = true;
    router.post(`/admin_dashboard/fines/${fine.id}/payment`, {}, {
        preserveScroll: true,
        onSuccess: () => {
            payTarget.value = null;
        },
        onError: (errors) => {
            paymentError.value = Object.values(errors)[0] || 'Unable to record this payment.';
        },
        onFinish: () => {
            processing.value = false;
        },
    });
};

useInertiaPolling(['summary', 'fines'], {
    enabled: () => !processing.value,
});
</script>

<template>
    <Head title="Fine Management" />

    <AdminLayout title="Fines">
        <div class="space-y-6">
            <div v-if="page.props.flash?.status" role="status" class="rounded-xl border border-[#40916C]/30 bg-white px-4 py-3 text-sm font-medium text-[#1B4332]">
                {{ page.props.flash.status }}
            </div>
            <div v-if="paymentError || page.props.errors?.fine" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ paymentError || page.props.errors?.fine }}
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <SummaryCard label="Total Assessed Fines" :value="formatPeso(props.summary.total)"><template #icon><Receipt class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Total Paid Fines" :value="formatPeso(props.summary.paid)"><template #icon><CheckCircle2 class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Total Unpaid Fines" :value="formatPeso(props.summary.unpaid)" :tone="props.summary.unpaid > 0 ? 'danger' : 'default'"><template #icon><AlertCircle class="h-4 w-4" /></template></SummaryCard>
            </div>

            <div class="flex flex-col gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs lg:flex-row">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input v-model="search" type="search" placeholder="Search fine ID, borrower, username, book, reason..." class="w-full rounded-xl border border-stone-200 py-2 pl-9 pr-3 text-sm" />
                </div>
                <select v-model="typeFilter" aria-label="Filter by fine type" class="rounded-xl border border-stone-200 px-3 py-2 text-sm">
                    <option value="All">All Fine Types</option>
                    <option value="Overdue">Overdue</option>
                    <option value="Damaged">Damaged</option>
                    <option value="Destroyed">Destroyed</option>
                    <option value="Lost">Lost</option>
                    <option value="Other">Other</option>
                    <option value="Unspecified">Unspecified legacy</option>
                </select>
                <select v-model="statusFilter" aria-label="Filter by payment status" class="rounded-xl border border-stone-200 px-3 py-2 text-sm">
                    <option value="All">All Statuses</option>
                    <option value="Unpaid">Unpaid</option>
                    <option value="Pending Verification">Pending Verification</option>
                    <option value="Rejected">Rejected</option>
                    <option value="Paid">Paid</option>
                    <option value="Waived">Waived</option>
                </select>
            </div>

            <EmptyState v-if="filteredFines.length === 0" title="No fines found" />

            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full min-w-[1350px] text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Fine ID</th>
                            <th class="px-4 py-3">Borrower</th>
                            <th class="px-4 py-3">Book Title</th>
                            <th class="px-4 py-3">ISBN</th>
                            <th class="px-4 py-3">Fine Type</th>
                            <th class="px-4 py-3">Overdue Days</th>
                            <th class="px-4 py-3">Reason</th>
                            <th class="px-4 py-3">Amount</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Assessed Date</th>
                            <th class="px-4 py-3">Assessed Time</th>
                            <th class="px-4 py-3">Paid Date</th>
                            <th class="px-4 py-3">Paid Time</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="fine in filteredFines" :key="fine.id" class="hover:bg-[#F8F5EE]/40">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-[#1B4332]">{{ fine.fineId }}</td>
                            <td class="px-4 py-3">
                                <p class="text-xs font-medium">{{ fine.borrowerName }}</p>
                                <p class="text-[11px] text-gray-500">@{{ fine.username }} · {{ fine.borrowerId || 'No ID' }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs font-medium">{{ fine.bookTitle }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ fine.isbn || '—' }}</td>
                            <td class="px-4 py-3 text-xs">{{ fine.fineType }}</td>
                            <td class="px-4 py-3 text-xs">{{ fine.overdueDays ?? '—' }}</td>
                            <td class="max-w-64 px-4 py-3 text-xs text-gray-600">{{ fine.reason }}</td>
                            <td class="px-4 py-3 text-xs font-semibold">{{ formatPeso(fine.amount) }}</td>
                            <td class="px-4 py-3"><StatusBadge :status="fine.status" /></td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ fine.assessedDate || '—' }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ fine.assessedTime || '—' }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ fine.paidDate || '—' }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ fine.paidTime || '—' }}</td>
                            <td class="px-4 py-3 text-right">
                                <button
                                    v-if="fine.status === 'Unpaid'"
                                    type="button"
                                    @click="payTarget = fine; paymentError = ''"
                                    class="rounded-lg bg-[#1B4332] px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-[#40916C]"
                                >
                                    Record Payment
                                </button>
                                <div v-else-if="fine.status === 'Pending Verification'" class="flex justify-end gap-2">
                                    <a v-if="fine.latestPayment?.proofUrl" :href="fine.latestPayment.proofUrl" target="_blank" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold hover:bg-slate-50">View Proof</a>
                                    <button type="button" @click="verificationTarget = fine" class="rounded-lg bg-emerald-700 px-2.5 py-1.5 text-xs font-semibold text-white">Verify</button>
                                    <button type="button" @click="rejectionTarget = fine; rejectionReason = ''" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700">Reject</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <ConfirmModal
            :open="!!payTarget"
            title="Record fine payment?"
            :record-name="payTarget?.fineId"
            :description="`Record full payment of ${formatPeso(payTarget?.amount)} from ${payTarget?.borrowerName}. This marks the fine as Paid.`"
            confirm-label="Record Payment"
            variant="success"
            :loading="processing"
            :error="paymentError"
            @close="payTarget = null"
            @confirm="recordPayment"
        />
        <ConfirmModal
            :open="!!verificationTarget"
            title="Verify fine payment?"
            :record-name="verificationTarget?.fineId"
            :description="`Confirm ${formatPeso(verificationTarget?.amount)} via ${verificationTarget?.latestPayment?.method || 'payment'} and mark this fine as Paid?`"
            confirm-label="Verify Payment"
            variant="success"
            :loading="processing"
            :error="paymentError"
            @close="verificationTarget = null"
            @confirm="verifyPayment"
        />
        <div v-if="rejectionTarget" class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F172A]/50 p-4" role="dialog" aria-modal="true">
            <div class="w-full max-w-md rounded-2xl bg-white p-5 shadow-2xl">
                <h2 class="font-serif text-lg font-semibold text-[#0F172A]">Reject payment</h2>
                <p class="mt-1 text-xs text-gray-500">{{ rejectionTarget.fineId }} · {{ formatPeso(rejectionTarget.amount) }}</p>
                <label class="mt-4 block text-xs font-semibold">Rejection reason *</label>
                <textarea v-model="rejectionReason" rows="4" required maxlength="1000" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" placeholder="Explain why this payment proof is rejected"></textarea>
                <p v-if="paymentError" class="mt-2 text-xs text-red-600">{{ paymentError }}</p>
                <div class="mt-4 flex justify-end gap-2"><button type="button" @click="rejectionTarget = null" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold">Cancel</button><button type="button" :disabled="processing" @click="rejectPayment" class="rounded-lg bg-red-600 px-3 py-2 text-xs font-semibold text-white">Reject Payment</button></div>
            </div>
        </div>
    </AdminLayout>
</template>
