<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { formatPeso, useBorrowerPrototype } from '@/Stores/borrowerPrototypeStore';
import { Search } from 'lucide-vue-next';

defineProps({ prototypeMode: { type: Boolean, default: false } });

const { state } = useBorrowerPrototype();
const search = ref('');
const dateFilter = ref('');
const detailItem = ref(null);

const filteredHistory = computed(() => {
    const q = search.value.trim().toLowerCase();
    return state.borrowingHistory.filter((h) => {
        const matchesQ = !q || h.bookTitle.toLowerCase().includes(q) || h.id.toLowerCase().includes(q);
        const matchesDate = !dateFilter.value || h.returnedDate >= dateFilter.value;
        return matchesQ && matchesDate;
    });
});
</script>

<template>
    <Head title="Borrowing History" />

    <BorrowerLayout title="Borrowing History" :prototype-mode="prototypeMode">
        <div class="space-y-5">
            <div class="flex flex-col sm:flex-row gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Search by Transaction ID or Book Title..."
                        class="w-full rounded-xl border border-stone-200 pl-10 pr-4 py-2 text-sm focus:border-[#40916C] focus:outline-none"
                    />
                </div>
                <input
                    v-model="dateFilter"
                    type="date"
                    class="rounded-xl border border-stone-200 px-3 py-2 text-sm focus:border-[#40916C] focus:outline-none"
                />
            </div>

            <EmptyState v-if="filteredHistory.length === 0" title="No completed transactions found" />

            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-5 py-3.5">Transaction ID</th>
                            <th class="px-5 py-3.5">Book Title</th>
                            <th class="px-5 py-3.5">Borrowed</th>
                            <th class="px-5 py-3.5">Due</th>
                            <th class="px-5 py-3.5">Returned</th>
                            <th class="px-5 py-3.5">Fine</th>
                            <th class="px-5 py-3.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr
                            v-for="txn in filteredHistory"
                            :key="txn.id"
                            @click="detailItem = txn"
                            class="cursor-pointer hover:bg-[#F8F5EE]/50"
                        >
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-[#1B4332]">{{ txn.id }}</td>
                            <td class="px-5 py-3.5 font-medium text-[#1F2937]">{{ txn.bookTitle }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">{{ txn.borrowedDate }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">{{ txn.dueDate }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">{{ txn.returnedDate }}</td>
                            <td class="px-5 py-3.5 text-xs font-semibold text-[#1F2937]">{{ formatPeso(txn.fineAmount) }}</td>
                            <td class="px-5 py-3.5"><StatusBadge :status="txn.status" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <ConfirmModal
            :open="!!detailItem"
            :title="`Transaction ${detailItem?.id}`"
            :message="`${detailItem?.bookTitle} — Borrowed ${detailItem?.borrowedDate}, Due ${detailItem?.dueDate}, Returned ${detailItem?.returnedDate}. Fine: ${formatPeso(detailItem?.fineAmount)}.`"
            confirm-label="Close"
            @close="detailItem = null"
            @confirm="detailItem = null"
        />
    </BorrowerLayout>
</template>
