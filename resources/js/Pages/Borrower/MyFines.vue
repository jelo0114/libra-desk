<script setup>
import { Head } from '@inertiajs/vue3';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';
import SummaryCard from '@/Components/Borrower/SummaryCard.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useInertiaPolling } from '@/Composables/useInertiaPolling';
import { AlertCircle, CheckCircle2, Receipt } from 'lucide-vue-next';

const props = defineProps({
    fines: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({ total: 0, paid: 0, unpaid: 0 }) },
    settings: { type: Object, default: () => ({ overdueRate: 0 }) },
});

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

            <EmptyState v-if="fines.length === 0" title="No fines recorded" />
            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full min-w-[1400px] text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-5 py-3.5">Fine ID</th>
                            <th class="px-5 py-3.5">Book Title</th>
                            <th class="px-5 py-3.5">ISBN</th>
                            <th class="px-5 py-3.5">Fine Type</th>
                            <th class="px-5 py-3.5">Reason</th>
                            <th class="px-5 py-3.5">Overdue Days</th>
                            <th class="px-5 py-3.5">Fine Amount</th>
                            <th class="px-5 py-3.5">Payment Status</th>
                            <th class="px-5 py-3.5">Assessed Date</th>
                            <th class="px-5 py-3.5">Assessed Time</th>
                            <th class="px-5 py-3.5">Paid Date</th>
                            <th class="px-5 py-3.5">Paid Time</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="fine in fines" :key="fine.id" class="hover:bg-[#F8F5EE]/40">
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-[#1B4332]">{{ fine.fineId }}</td>
                            <td class="px-5 py-3.5 font-medium text-[#1F2937]">{{ fine.bookTitle }}</td>
                            <td class="px-5 py-3.5 font-mono text-xs">{{ fine.isbn || '—' }}</td>
                            <td class="px-5 py-3.5 text-xs">{{ fine.fineType }}</td>
                            <td class="max-w-72 px-5 py-3.5 text-xs text-gray-600">{{ fine.reason }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-600">{{ fine.overdueDays ?? '—' }}</td>
                            <td class="px-5 py-3.5 text-xs font-semibold text-[#1F2937]">{{ formatPeso(fine.amount) }}</td>
                            <td class="px-5 py-3.5"><StatusBadge :status="fine.status" /></td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">{{ fine.assessedDate || '—' }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">{{ fine.assessedTime || '—' }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">{{ fine.paidDate || '—' }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">{{ fine.paidTime || '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </BorrowerLayout>
</template>
