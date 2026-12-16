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
const receiptTarget = ref(null);
const printingReceipt = ref(false);

const printReceipt = () => {
    const r = receiptTarget.value;
    if (!r || printingReceipt.value) return;
    printingReceipt.value = true;
    const esc = (v) => String(v ?? '—').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    const html = `<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8" />
<title>Official Payment Receipt - ${esc(r.receiptNumber)}</title>
<style>
  @page { size: A4; margin: 16mm; }
  body { font-family: system-ui, -apple-system, sans-serif; color: #1F2937; margin: 0; padding: 24px; }
  .receipt { max-width: 560px; margin: 0 auto; border: 1px solid #d6d3d1; padding: 28px; border-radius: 10px; }
  .header { text-align: center; border-bottom: 1px solid #e7e5e4; padding-bottom: 14px; margin-bottom: 16px; }
  .brand { font-size: 22px; font-weight: 700; color: #1B4332; margin: 0; }
  .tag { font-size: 11px; color: #6b7280; margin: 2px 0 0; }
  .title { font-size: 12px; font-weight: 700; letter-spacing: 0.08em; margin: 10px 0 0; }
  .row { display: flex; justify-content: space-between; font-size: 12px; padding: 5px 0; }
  .label { color: #6b7280; }
  .val { font-weight: 600; text-align: right; }
  .divider { border-top: 1px solid #e7e5e4; margin: 8px 0; }
  .sig { margin-top: 40px; display: flex; justify-content: flex-end; }
  .sig-box { width: 220px; text-align: center; }
  .sig-line { border-bottom: 1px solid #6b7280; height: 28px; }
  .sig-text { font-size: 11px; font-weight: 600; margin-top: 6px; }
</style>
</head>
<body>
  <div class="receipt">
    <div class="header">
      <h1 class="brand">Libra Desk</h1>
      <p class="tag">Your Gateway to Knowledge.</p>
      <p class="title">OFFICIAL PAYMENT RECEIPT</p>
    </div>
    <div class="row"><span class="label">Receipt Number</span><span class="val">${esc(r.receiptNumber)}</span></div>
    <div class="row"><span class="label">Transaction Reference</span><span class="val">${esc(r.fineId)}</span></div>
    <div class="row"><span class="label">Payment Date &amp; Time</span><span class="val">${esc(r.paidDate)} ${esc(r.paidTime)} (PHT)</span></div>
    <div class="divider"></div>
    <div class="row"><span class="label">Borrower Name</span><span class="val">${esc(r.borrowerName)}</span></div>
    <div class="row"><span class="label">Borrower ID</span><span class="val">${esc(r.borrowerId || r.username)}</span></div>
    <div class="row"><span class="label">Book Title</span><span class="val">${esc(r.bookTitle)}</span></div>
    <div class="row"><span class="label">ISBN</span><span class="val">${esc(r.isbn)}</span></div>
    <div class="row"><span class="label">Fine Type</span><span class="val">${esc(r.fineType)}</span></div>
    <div class="row"><span class="label">Fine Description</span><span class="val">${esc(r.reason)}</span></div>
    <div class="divider"></div>
    <div class="row"><span class="label">Original Fine Amount</span><span class="val">${esc(formatPeso(r.amount))}</span></div>
    <div class="row"><span class="label">Previous Outstanding Balance</span><span class="val">${esc(formatPeso(r.amount))}</span></div>
    <div class="row"><span class="label">Amount Received (CASH)</span><span class="val">${esc(formatPeso(r.amount))}</span></div>
    <div class="row"><span class="label">Remaining Balance</span><span class="val">₱0.00</span></div>
    <div class="divider"></div>
    <div class="row"><span class="label">Payment Method</span><span class="val">CASH</span></div>
    <div class="row"><span class="label">Payment Status</span><span class="val">PAID</span></div>
    <div class="row"><span class="label">Received By</span><span class="val">${esc(r.receivedBy)}</span></div>
    <div class="sig">
      <div class="sig-box">
        <div class="sig-line"></div>
        <div class="sig-text">Authorized Receiver Signature</div>
      </div>
    </div>
  </div>
</body>
</html>`;

    const iframe = document.createElement('iframe');
    iframe.style.position = 'fixed';
    iframe.style.right = '0';
    iframe.style.bottom = '0';
    iframe.style.width = '0';
    iframe.style.height = '0';
    iframe.style.border = '0';
    document.body.appendChild(iframe);

    const cleanup = () => {
        printingReceipt.value = false;
        if (iframe.parentNode) iframe.parentNode.removeChild(iframe);
    };

    const doc = iframe.contentWindow?.document;
    if (!doc) {
        cleanup();
        return;
    }
    doc.open();
    doc.write(html);
    doc.close();

    iframe.contentWindow.onafterprint = cleanup;
    setTimeout(() => {
        iframe.contentWindow?.focus();
        iframe.contentWindow?.print();
        setTimeout(cleanup, 1500);
    }, 100);
};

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
                                <button
                                    v-else-if="fine.status === 'Paid' && fine.receiptNumber"
                                    type="button"
                                    @click="receiptTarget = fine"
                                    class="rounded-lg border border-[#1B4332]/30 bg-[#D8F3DC]/60 px-2.5 py-1.5 text-xs font-semibold text-[#1B4332] hover:bg-[#D8F3DC]"
                                >
                                    View Receipt
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-if="payTarget" class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F172A]/50 p-4 print:hidden" role="dialog" aria-modal="true">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl space-y-4">
                <h2 class="font-serif text-lg font-semibold text-[#0F172A]">Confirm Cash Payment</h2>
                <div class="rounded-xl border border-stone-200 bg-[#F8F5EE] p-4 text-xs space-y-1.5">
                    <p><span class="text-gray-500">Fine Reference:</span> <span class="font-semibold text-[#1B4332]">{{ payTarget.fineId }}</span></p>
                    <p><span class="text-gray-500">Borrower:</span> <span class="font-semibold">{{ payTarget.borrowerName }} ({{ payTarget.borrowerId || payTarget.username }})</span></p>
                    <p><span class="text-gray-500">Book Title:</span> <span class="font-medium">{{ payTarget.bookTitle }}</span></p>
                    <div class="border-t border-stone-200 pt-2 mt-2 space-y-1">
                        <p class="flex justify-between"><span>Outstanding Amount:</span> <span class="font-semibold">{{ formatPeso(payTarget.amount) }}</span></p>
                        <p class="flex justify-between"><span>Amount Received (CASH):</span> <span class="font-semibold text-emerald-700">{{ formatPeso(payTarget.amount) }}</span></p>
                        <p class="flex justify-between"><span>Remaining Balance:</span> <span class="font-semibold">₱0.00</span></p>
                    </div>
                </div>
                <p class="text-xs text-gray-600">Are you sure you want to record this cash payment and mark {{ payTarget.fineId }} as Paid?</p>
                <p v-if="paymentError" class="text-xs text-red-600">{{ paymentError }}</p>
                <div class="flex justify-end gap-2">
                    <button type="button" :disabled="processing" @click="payTarget = null" class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-semibold">Cancel</button>
                    <button type="button" :disabled="processing" @click="recordPayment" class="rounded-xl bg-[#1B4332] px-4 py-2 text-xs font-semibold text-white hover:bg-[#40916C] disabled:opacity-50">
                        {{ processing ? 'Saving...' : 'Confirm and Save' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Official Printable Cash Payment Receipt Modal -->
        <div v-if="receiptTarget" class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F172A]/50 p-4 print:static print:bg-white print:p-0" role="dialog" aria-modal="true">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 sm:p-8 shadow-2xl print:shadow-none print:rounded-none">
                <div class="text-center border-b border-stone-200 pb-4">
                    <h2 class="font-serif text-2xl font-bold text-[#1B4332]">Libra Desk</h2>
                    <p class="text-xs text-gray-500">Your Gateway to Knowledge.</p>
                    <p class="mt-2 text-xs font-semibold uppercase tracking-wider text-[#1F2937]">Official Cash Payment Receipt</p>
                </div>

                <dl class="mt-4 space-y-2 text-xs">
                    <div class="flex justify-between"><dt class="text-gray-500">Receipt Number</dt><dd class="font-mono font-semibold text-[#1B4332]">{{ receiptTarget.receiptNumber }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Transaction Reference</dt><dd class="font-mono font-semibold">{{ receiptTarget.fineId }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Borrower Name</dt><dd class="font-semibold">{{ receiptTarget.borrowerName }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Borrower ID</dt><dd>{{ receiptTarget.borrowerId || receiptTarget.username }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Book Title</dt><dd class="font-medium">{{ receiptTarget.bookTitle }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Fine Description</dt><dd>{{ receiptTarget.reason }}</dd></div>
                    <div class="flex justify-between border-t border-stone-100 pt-2"><dt class="text-gray-500">Original Fine Amount</dt><dd class="font-semibold">{{ formatPeso(receiptTarget.amount) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Amount Received (CASH)</dt><dd class="font-semibold text-emerald-700">{{ formatPeso(receiptTarget.amount) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Remaining Balance</dt><dd class="font-semibold">₱0.00</dd></div>
                    <div class="flex justify-between border-t border-stone-100 pt-2"><dt class="text-gray-500">Payment Method</dt><dd class="font-semibold">CASH</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Payment Date &amp; Time</dt><dd>{{ receiptTarget.paidDate }} {{ receiptTarget.paidTime }} (PHT)</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Received By</dt><dd class="font-semibold">{{ receiptTarget.receivedBy }}</dd></div>
                </dl>

                <div class="mt-8 pt-4 border-t border-stone-200 flex justify-end">
                    <div class="w-56 text-center">
                        <div class="border-b border-gray-400 h-8"></div>
                        <p class="mt-1 text-[11px] font-semibold text-[#1F2937]">Authorized Receiver Signature</p>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-2 print:hidden">
                    <button type="button" @click="receiptTarget = null" class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-semibold">Close</button>
                    <button type="button" :disabled="printingReceipt" @click="printReceipt" class="rounded-xl bg-[#1B4332] px-4 py-2 text-xs font-semibold text-white hover:bg-[#40916C] disabled:opacity-50">
                        {{ printingReceipt ? 'Preparing Print...' : 'Print Receipt' }}
                    </button>
                </div>
            </div>
        </div>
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
