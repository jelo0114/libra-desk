<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useInertiaPolling } from '@/Composables/useInertiaPolling';
import { Search } from 'lucide-vue-next';

const props = defineProps({ history: { type: Array, default: () => [] } });
const search = ref('');
const dateFilter = ref('');
const detailItem = ref(null);

const filteredHistory = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.history.filter((item) => {
        const matchesSearch = !query
            || item.bookTitle.toLowerCase().includes(query)
            || item.transactionId.toLowerCase().includes(query);
        const matchesDate = !dateFilter.value || (item.returnedDate || item.borrowedDate) >= dateFilter.value;

        return matchesSearch && matchesDate;
    });
});

const formatPeso = (amount) => `₱${Number(amount || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

useInertiaPolling(['history']);
</script>

<template>
    <Head title="Borrowing History" />
    <BorrowerLayout title="Borrowing History">
        <div class="space-y-5">
            <div class="flex flex-col gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs sm:flex-row">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input v-model="search" type="search" placeholder="Search by Transaction ID or Book Title..." class="w-full rounded-xl border border-stone-200 py-2 pl-10 pr-4 text-sm" />
                </div>
                <input v-model="dateFilter" aria-label="Filter by transaction date" type="date" class="rounded-xl border border-stone-200 px-3 py-2 text-sm" />
            </div>

            <EmptyState v-if="filteredHistory.length === 0" title="No borrowing transactions found" />
            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr><th class="px-5 py-3.5">Transaction ID</th><th class="px-5 py-3.5">Book Title</th><th class="px-5 py-3.5">Borrowed</th><th class="px-5 py-3.5">Due</th><th class="px-5 py-3.5">Returned</th><th class="px-5 py-3.5">Fine</th><th class="px-5 py-3.5">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="item in filteredHistory" :key="item.id" @click="detailItem = item" class="cursor-pointer hover:bg-[#F8F5EE]/50">
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-[#1B4332]">{{ item.transactionId }}</td>
                            <td class="px-5 py-3.5 font-medium text-[#1F2937]">{{ item.bookTitle }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">{{ item.borrowedDate }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">{{ item.dueDate }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">{{ item.returnedDate || '—' }}</td>
                            <td class="px-5 py-3.5 text-xs font-semibold text-[#1F2937]">{{ formatPeso(item.fineAmount) }}</td>
                            <td class="px-5 py-3.5"><StatusBadge :status="item.status" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <ConfirmModal
            :open="!!detailItem"
            :title="`Transaction ${detailItem?.transactionId}`"
            :message="`${detailItem?.bookTitle} — Borrowed ${detailItem?.borrowedDate}, due ${detailItem?.dueDate}, returned ${detailItem?.returnedDate || 'not yet returned'}. Assessed fines: ${formatPeso(detailItem?.fineAmount)}.`"
            confirm-label="Close"
            @close="detailItem = null"
            @confirm="detailItem = null"
        />
    </BorrowerLayout>
</template>
