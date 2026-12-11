<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import SummaryCard from '@/Components/Borrower/SummaryCard.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { formatPeso, useAdminPrototype } from '@/Stores/borrowerPrototypeStore';
import { AlertCircle, CheckCircle2, Receipt, Search } from 'lucide-vue-next';

defineProps({ prototypeMode: { type: Boolean, default: false } });

const { state, recordFinePayment } = useAdminPrototype();
const search = ref('');
const statusFilter = ref('All');
const payTarget = ref(null);

const summary = computed(() => ({
    total: state.fines.reduce((s, f) => s + Number(f.fineAmount), 0),
    paid: state.fines.filter((f) => f.paymentStatus === 'Paid').reduce((s, f) => s + Number(f.fineAmount), 0),
    unpaid: state.fines.filter((f) => f.paymentStatus === 'Unpaid').reduce((s, f) => s + Number(f.fineAmount), 0),
}));

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    return state.fines.filter((f) => {
        const matchQ = !q || f.id.toLowerCase().includes(q) || f.borrowerName.toLowerCase().includes(q) || f.bookTitle.toLowerCase().includes(q);
        const matchS = statusFilter.value === 'All' || f.paymentStatus === statusFilter.value;
        return matchQ && matchS;
    });
});
</script>

<template>
    <Head title="Fine Management" />

    <AdminLayout title="Fines" :prototype-mode="prototypeMode">
        <div class="space-y-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <SummaryCard label="Total Assessed Fines" :value="formatPeso(summary.total)"><template #icon><Receipt class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Total Paid Fines" :value="formatPeso(summary.paid)"><template #icon><CheckCircle2 class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Total Unpaid Fines" :value="formatPeso(summary.unpaid)" :tone="summary.unpaid > 0 ? 'danger' : 'default'"><template #icon><AlertCircle class="h-4 w-4" /></template></SummaryCard>
            </div>

            <div class="flex flex-col sm:flex-row gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input v-model="search" type="text" placeholder="Search fine ID, borrower, book..." class="w-full rounded-xl border border-stone-200 pl-9 pr-3 py-2 text-sm" />
                </div>
                <select v-model="statusFilter" class="rounded-xl border border-stone-200 px-3 py-2 text-sm">
                    <option value="All">All Statuses</option>
                    <option value="Unpaid">Unpaid</option>
                    <option value="Paid">Paid</option>
                </select>
            </div>

            <EmptyState v-if="filtered.length === 0" title="No fines found" />

            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Fine ID</th>
                            <th class="px-4 py-3">Borrower</th>
                            <th class="px-4 py-3">Book Title</th>
                            <th class="px-4 py-3">Overdue</th>
                            <th class="px-4 py-3">Amount</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Paid Date</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="fine in filtered" :key="fine.id">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-[#1B4332]">{{ fine.id }}</td>
                            <td class="px-4 py-3 text-xs">{{ fine.borrowerName }}</td>
                            <td class="px-4 py-3 text-xs font-medium">{{ fine.bookTitle }}</td>
                            <td class="px-4 py-3 text-xs">{{ fine.overdueDays }}d</td>
                            <td class="px-4 py-3 text-xs font-semibold">{{ formatPeso(fine.fineAmount) }}</td>
                            <td class="px-4 py-3"><StatusBadge :status="fine.paymentStatus" /></td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ fine.paymentDate || '—' }}</td>
                            <td class="px-4 py-3 text-right">
                                <button
                                    v-if="fine.paymentStatus === 'Unpaid'"
                                    type="button"
                                    @click="payTarget = fine"
                                    class="rounded-lg bg-[#1B4332] px-2.5 py-1 text-xs font-semibold text-white hover:bg-[#40916C]"
                                >
                                    Record Payment
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <ConfirmModal
            :open="!!payTarget"
            title="Record Simulated Payment"
            :message="`Mark fine ${payTarget?.id} (${formatPeso(payTarget?.fineAmount)}) for ${payTarget?.borrowerName} as Paid?`"
            confirm-label="Record Payment"
            @close="payTarget = null"
            @confirm="recordFinePayment(payTarget.id); payTarget = null"
        />
    </AdminLayout>
</template>
