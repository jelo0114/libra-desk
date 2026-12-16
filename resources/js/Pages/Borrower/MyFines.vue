<script setup>
import { ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';
import SummaryCard from '@/Components/Borrower/SummaryCard.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useInertiaPolling } from '@/Composables/useInertiaPolling';
import { AlertCircle, CheckCircle2, Receipt, ExternalLink, Eye, X } from 'lucide-vue-next';

const props = defineProps({
    fines: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({ total: 0, paid: 0, unpaid: 0 }) },
    settings: { type: Object, default: () => ({ overdueRate: 0 }) },
    paymentHistory: { type: Array, default: () => [] },
});
const page = usePage();
const evidenceTarget = ref(null);
const previewImage = ref(null);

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
                            <th class="px-5 py-3.5 text-right">Damage Evidence</th>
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
                                <button
                                    v-if="fine.damageEvidence?.length"
                                    type="button"
                                    @click="evidenceTarget = fine"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-[#1B4332]/30 bg-[#D8F3DC]/60 px-3 py-1.5 text-xs font-semibold text-[#1B4332] hover:bg-[#D8F3DC]"
                                >
                                    <Eye class="h-3.5 w-3.5" />
                                    <span>View ({{ fine.damageEvidence.length }})</span>
                                </button>
                                <span v-else class="text-xs text-gray-400">No evidence uploaded yet</span>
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
                            <tr><th class="px-4 py-3">Fine ID</th><th class="px-4 py-3">Amount</th><th class="px-4 py-3">Submission Date</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Verification Date</th><th class="px-4 py-3">Reference</th><th class="px-4 py-3">Proof</th></tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            <tr v-for="payment in paymentHistory" :key="payment.id">
                                <td class="px-4 py-3 font-mono text-xs">{{ payment.fineId }}</td>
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

        <!-- Damage Evidence Modal -->
        <div v-if="evidenceTarget" class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F172A]/50 p-4" role="dialog" aria-modal="true" @click.self="evidenceTarget = null">
            <div class="flex max-h-[85vh] w-full max-w-xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-stone-100 px-5 py-4">
                    <div>
                        <p class="text-xs font-semibold text-[#40916C]">{{ evidenceTarget.fineId }}</p>
                        <h2 class="font-serif text-lg font-semibold text-[#1B4332]">Damage Evidence · {{ evidenceTarget.bookTitle }}</h2>
                    </div>
                    <button type="button" @click="evidenceTarget = null" class="rounded-lg p-1.5 text-gray-400 hover:bg-stone-100">
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <div class="flex-1 space-y-4 overflow-y-auto p-5">
                    <div v-for="(img, idx) in evidenceTarget.damageEvidence" :key="img.id" class="space-y-1.5">
                        <p class="text-xs font-semibold text-gray-500">Image {{ idx + 1 }} of {{ evidenceTarget.damageEvidence.length }}</p>
                        <button type="button" @click="previewImage = img" class="block w-full overflow-hidden rounded-xl border border-stone-200 bg-stone-50">
                            <img :src="img.url" :alt="`Damage evidence ${idx + 1}`" class="max-h-80 w-full object-contain" />
                        </button>
                    </div>
                </div>
                <div class="flex justify-end border-t border-stone-100 px-5 py-3">
                    <button type="button" @click="evidenceTarget = null" class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-semibold">Close</button>
                </div>
            </div>
        </div>

        <!-- Full-Size Image Preview -->
        <div v-if="previewImage" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/80 p-4" @click.self="previewImage = null">
            <button type="button" @click="previewImage = null" class="absolute right-4 top-4 rounded-full bg-white/90 p-2 text-gray-800"><X class="h-5 w-5" /></button>
            <img :src="previewImage.url" alt="Enlarged damage evidence" class="max-h-[90vh] max-w-[90vw] rounded-xl object-contain" />
        </div>
    </BorrowerLayout>
</template>
