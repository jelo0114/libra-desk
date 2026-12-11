<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';
import SummaryCard from '@/Components/Borrower/SummaryCard.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { formatPeso, useBorrowerPrototype } from '@/Stores/borrowerPrototypeStore';
import { AlertCircle, CheckCircle2, Receipt } from 'lucide-vue-next';

defineProps({ prototypeMode: { type: Boolean, default: false } });

const { state } = useBorrowerPrototype();

const totalFines = computed(() =>
    state.fines.reduce((sum, f) => sum + Number(f.fineAmount), 0)
);
const paidFines = computed(() =>
    state.fines.filter((f) => f.paymentStatus === 'Paid').reduce((sum, f) => sum + Number(f.fineAmount), 0)
);
const unpaidFines = computed(() =>
    state.fines.filter((f) => f.paymentStatus === 'Unpaid').reduce((sum, f) => sum + Number(f.fineAmount), 0)
);
</script>

<template>
    <Head title="My Fines" />

    <BorrowerLayout title="My Fines" :prototype-mode="prototypeMode">
        <div class="space-y-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <SummaryCard label="Total Fines" :value="formatPeso(totalFines)">
                    <template #icon><Receipt class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard label="Paid Fines" :value="formatPeso(paidFines)">
                    <template #icon><CheckCircle2 class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard label="Unpaid Fines" :value="formatPeso(unpaidFines)" :tone="unpaidFines > 0 ? 'danger' : 'default'">
                    <template #icon><AlertCircle class="h-4 w-4" /></template>
                </SummaryCard>
            </div>

            <p class="text-xs text-gray-500">
                Current library overdue fine rate: <span class="font-semibold text-[#1B4332]">{{ formatPeso(state.librarySettings.overdueFineRatePerDay) }} / day</span>.
            </p>

            <EmptyState v-if="state.fines.length === 0" title="No fines recorded" />

            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-5 py-3.5">Fine ID</th>
                            <th class="px-5 py-3.5">Book Title</th>
                            <th class="px-5 py-3.5">Overdue Days</th>
                            <th class="px-5 py-3.5">Fine Amount</th>
                            <th class="px-5 py-3.5">Payment Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="fine in state.fines" :key="fine.id" class="hover:bg-[#F8F5EE]/40">
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-[#1B4332]">{{ fine.id }}</td>
                            <td class="px-5 py-3.5 font-medium text-[#1F2937]">{{ fine.bookTitle }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-600">{{ fine.overdueDays }} days</td>
                            <td class="px-5 py-3.5 text-xs font-semibold text-[#1F2937]">{{ formatPeso(fine.fineAmount) }}</td>
                            <td class="px-5 py-3.5"><StatusBadge :status="fine.paymentStatus" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </BorrowerLayout>
</template>
