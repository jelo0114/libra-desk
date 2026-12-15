<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';
import SummaryCard from '@/Components/Borrower/SummaryCard.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useInertiaPolling } from '@/Composables/useInertiaPolling';
import { AlertCircle, CheckCircle2, Receipt, CreditCard, Wallet, Upload, ExternalLink, X } from 'lucide-vue-next';

const props = defineProps({
    fines: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({ total: 0, paid: 0, unpaid: 0 }) },
    settings: { type: Object, default: () => ({ overdueRate: 0 }) },
    paymentHistory: { type: Array, default: () => [] },
    gcash: { type: Object, default: () => ({ accountName: 'Libra Desk Library', accountNumber: 'Not configured' }) },
});
const page = usePage();
const payTarget = ref(null);
const selectedMethod = ref('');
const paymentForm = useForm({ payment_method: '', reference_number: '', proof: null });
const paymentError = ref('');

const openPayment = (fine) => {
    payTarget.value = fine;
    selectedMethod.value = '';
    paymentError.value = '';
    paymentForm.reset();
};

const selectMethod = (method) => {
    selectedMethod.value = method;
    paymentForm.payment_method = method;
};

const submitPayment = () => {
    if (!payTarget.value || paymentForm.processing) return;
    paymentError.value = '';
    paymentForm.post(`/borrower_dashboard/fines/${payTarget.value.id}/payment`, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            payTarget.value = null;
            selectedMethod.value = '';
            paymentForm.reset();
        },
        onError: (errors) => { paymentError.value = Object.values(errors)[0] || 'Unable to submit payment.'; },
    });
};

const formatPeso = (amount) => `₱${Number(amount || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

useInertiaPolling(['fines', 'summary', 'settings']);
</script>

<template>
    <Head title="My Fines" />
    <BorrowerLayout title="My Fines">
        <div class="space-y-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <SummaryCard label="Total Fines" :value="formatPeso(summary.total)"><template #icon><Receipt class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Paid Fines" :value="formatPeso(summary.paid)"><template #icon><CheckCircle2 class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Unpaid Fines" :value="formatPeso(summary.unpaid)" :tone="summary.unpaid > 0 ? 'danger' : 'default'"><template #icon><AlertCircle class="h-4 w-4" /></template></SummaryCard>
            </div>

            <p class="text-xs text-gray-500">Current library overdue fine rate: <span class="font-semibold text-[#1B4332]">{{ formatPeso(settings.overdueRate) }} / day</span>.</p>

            <div v-if="page.props.flash?.status" role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ page.props.flash.status }}</div>
            <div v-if="paymentError" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ paymentError }}</div>

            <EmptyState v-if="fines.length === 0" title="No fines recorded" />
            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-5 py-3.5">Fine ID</th>
                            <th class="px-5 py-3.5">Book Title</th>
                            <th class="px-5 py-3.5">Reason</th>
                            <th class="px-5 py-3.5">Fine Amount</th>
                            <th class="px-5 py-3.5">Date Issued</th>
                            <th class="px-5 py-3.5">Payment Status</th>
                            <th class="px-5 py-3.5 text-right">Payment</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="fine in fines" :key="fine.id" class="hover:bg-[#F8F5EE]/40">
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-[#1B4332]">{{ fine.fineId }}</td>
                            <td class="px-5 py-3.5 font-medium text-[#1F2937]">{{ fine.bookTitle }}</td>
                            <td class="max-w-72 px-5 py-3.5 text-xs text-gray-600">{{ fine.reason }}</td>
                            <td class="px-5 py-3.5 text-xs font-semibold text-[#1F2937]">{{ formatPeso(fine.amount) }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">{{ fine.assessedDate || '—' }}</td>
                            <td class="px-5 py-3.5"><StatusBadge :status="fine.status" /></td>
                            <td class="px-5 py-3.5 text-right">
                                <button v-if="fine.status === 'Unpaid' || fine.status === 'Rejected'" type="button" @click="openPayment(fine)" class="rounded-lg bg-[#2563EB] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#1D4ED8]">Pay</button>
                                <span v-else-if="fine.status === 'Pending Verification'" class="text-xs font-medium text-amber-700">Pending</span>
                                <span v-else class="text-xs font-medium text-emerald-700">Paid</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <section class="space-y-3">
                <h2 class="font-serif text-base font-semibold text-[#0F172A]">Payment History</h2>
                <EmptyState v-if="paymentHistory.length === 0" title="No payment history" />
                <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                    <table class="w-full min-w-[850px] text-left text-sm">
                        <thead class="border-b border-stone-100 bg-slate-50 text-xs uppercase text-gray-500">
                            <tr><th class="px-4 py-3">Fine ID</th><th class="px-4 py-3">Payment Method</th><th class="px-4 py-3">Amount</th><th class="px-4 py-3">Submission Date</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Verification Date</th><th class="px-4 py-3">Reference</th><th class="px-4 py-3">Proof</th></tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            <tr v-for="payment in paymentHistory" :key="payment.id">
                                <td class="px-4 py-3 font-mono text-xs">{{ payment.fineId }}</td>
                                <td class="px-4 py-3 text-xs">{{ payment.method }}</td>
                                <td class="px-4 py-3 text-xs font-semibold">{{ formatPeso(payment.amount) }}</td>
                                <td class="px-4 py-3 text-xs text-gray-500">{{ payment.submittedAt || '—' }}</td>
                                <td class="px-4 py-3"><StatusBadge :status="payment.status" /></td>
                                <td class="px-4 py-3 text-xs text-gray-500">{{ payment.verifiedAt || '—' }}</td>
                                <td class="px-4 py-3 text-xs">{{ payment.referenceNumber || '—' }}</td>
                                <td class="px-4 py-3"><a v-if="payment.proofUrl" :href="payment.proofUrl" target="_blank" class="inline-flex items-center gap-1 text-xs font-semibold text-[#2563EB]"><ExternalLink class="h-3 w-3" />View</a><span v-else>—</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <div v-if="payTarget" class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F172A]/50 p-4" role="dialog" aria-modal="true">
            <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div><p class="text-xs font-semibold text-[#2563EB]">Fine {{ payTarget.fineId }}</p><h2 class="mt-1 font-serif text-lg font-semibold text-[#0F172A]">Choose payment method</h2></div>
                    <button type="button" @click="payTarget = null" class="rounded-lg p-2 text-gray-400 hover:bg-slate-100"><X class="h-5 w-5" /></button>
                </div>
                <div class="space-y-4 p-5">
                    <div class="grid grid-cols-2 gap-3">
                        <button type="button" @click="selectMethod('GCash')" :class="['flex items-center gap-3 rounded-xl border p-4 text-left', selectedMethod === 'GCash' ? 'border-[#2563EB] bg-blue-50' : 'border-slate-200']"><CreditCard class="h-5 w-5 text-[#2563EB]" /><span class="text-sm font-semibold">GCash</span></button>
                        <button type="button" @click="selectMethod('Cash')" :class="['flex items-center gap-3 rounded-xl border p-4 text-left', selectedMethod === 'Cash' ? 'border-[#2563EB] bg-blue-50' : 'border-slate-200']"><Wallet class="h-5 w-5 text-[#2563EB]" /><span class="text-sm font-semibold">Cash</span></button>
                    </div>

                    <div v-if="selectedMethod === 'GCash'" class="space-y-4 rounded-xl border border-slate-200 p-4">
                        <div class="grid grid-cols-2 gap-3 text-sm"><div><p class="text-xs text-gray-500">Account Name</p><p class="font-semibold">{{ gcash.accountName }}</p></div><div><p class="text-xs text-gray-500">GCash Number</p><p class="font-semibold">{{ gcash.accountNumber }}</p></div></div>
                        <div class="rounded-lg bg-slate-50 p-3"><p class="text-xs text-gray-500">Amount to pay</p><p class="text-lg font-bold text-[#0F172A]">{{ formatPeso(payTarget.amount) }}</p></div>
                        <div><label class="mb-1 block text-xs font-semibold">Payment proof *</label><input type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required @input="paymentForm.proof = $event.target.files[0]" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" /><p v-if="paymentForm.errors.proof" class="mt-1 text-xs text-red-600">{{ paymentForm.errors.proof }}</p></div>
                        <div><label class="mb-1 block text-xs font-semibold">Reference number <span class="font-normal text-gray-400">(optional)</span></label><input v-model="paymentForm.reference_number" maxlength="100" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" /></div>
                    </div>

                    <div v-if="selectedMethod === 'Cash'" class="rounded-xl border border-blue-100 bg-blue-50 p-4 text-sm text-[#0F172A]">Thank you for using this app! Please proceed to the library counter to settle your fine payment.</div>
                    <p v-if="paymentError" class="rounded-lg bg-red-50 px-3 py-2 text-xs text-red-700">{{ paymentError }}</p>
                    <button v-if="selectedMethod === 'Cash'" type="button" :disabled="paymentForm.processing" @click="submitPayment" class="w-full rounded-xl bg-[#2563EB] px-4 py-3 text-sm font-semibold text-white disabled:opacity-50">I Understand</button>
                    <button v-else-if="selectedMethod === 'GCash'" type="button" :disabled="paymentForm.processing" @click="submitPayment" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#2563EB] px-4 py-3 text-sm font-semibold text-white disabled:opacity-50"><Upload class="h-4 w-4" />Submit Payment</button>
                </div>
            </div>
        </div>
    </BorrowerLayout>
</template>
