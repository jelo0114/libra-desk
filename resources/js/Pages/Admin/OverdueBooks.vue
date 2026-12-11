<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import SummaryCard from '@/Components/Borrower/SummaryCard.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useInertiaPolling } from '@/Composables/useInertiaPolling';
import { AlertTriangle, Receipt, Search, Users } from 'lucide-vue-next';

const props = defineProps({
    summary: { type: Object, required: true },
    overdueBooks: { type: Array, required: true },
    settings: { type: Object, required: true },
});

const search = ref('');
const sortDescending = ref(true);

const overdueList = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.overdueBooks
        .filter((book) =>
            !query
            || book.borrowerName.toLowerCase().includes(query)
            || book.username.toLowerCase().includes(query)
            || book.bookTitle.toLowerCase().includes(query)
            || book.transactionId.toLowerCase().includes(query)
        )
        .sort((first, second) =>
            sortDescending.value
                ? second.overdueDays - first.overdueDays
                : first.overdueDays - second.overdueDays
        );
});

const formatPeso = (amount) => `₱${Number(amount || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

useInertiaPolling(['summary', 'overdueBooks', 'settings']);
</script>

<template>
    <Head title="Overdue Books" />

    <AdminLayout title="Overdue Books">
        <div class="space-y-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <SummaryCard label="Total Overdue Books" :value="props.summary.total" :tone="props.summary.total > 0 ? 'danger' : 'default'"><template #icon><AlertTriangle class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Affected Borrowers" :value="props.summary.borrowers"><template #icon><Users class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Estimated Overdue Fines" :value="formatPeso(props.summary.estimatedFines)" tone="warning"><template #icon><Receipt class="h-4 w-4" /></template></SummaryCard>
            </div>

            <div class="flex flex-col gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs sm:flex-row">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input v-model="search" type="search" placeholder="Search borrower, username, transaction, or book..." class="w-full rounded-xl border border-stone-200 py-2 pl-9 pr-3 text-sm" />
                </div>
                <button type="button" @click="sortDescending = !sortDescending" class="rounded-xl border border-stone-200 px-3 py-2 text-xs font-semibold text-[#1B4332] hover:bg-[#F8F5EE]">
                    Overdue Days: {{ sortDescending ? 'Highest First' : 'Lowest First' }}
                </button>
            </div>

            <p class="text-xs text-gray-500">Estimated amounts use the current rate of {{ formatPeso(props.settings.overdueRate) }} per day. Fines are created only after return inspection.</p>

            <EmptyState v-if="overdueList.length === 0" title="No overdue books" />

            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full min-w-[880px] text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Transaction ID</th>
                            <th class="px-4 py-3">Borrower</th>
                            <th class="px-4 py-3">Book Title</th>
                            <th class="px-4 py-3">Due Date</th>
                            <th class="px-4 py-3">Overdue Days</th>
                            <th class="px-4 py-3">Estimated Fine</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="book in overdueList" :key="book.id" class="hover:bg-[#F8F5EE]/40">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-[#1B4332]">{{ book.transactionId }}</td>
                            <td class="px-4 py-3">
                                <p class="text-xs font-medium">{{ book.borrowerName }}</p>
                                <p class="text-[11px] text-gray-500">@{{ book.username }} · {{ book.borrowerId || 'No ID' }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs font-medium">{{ book.bookTitle }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ book.dueDate }}</td>
                            <td class="px-4 py-3 text-xs font-semibold text-red-700">{{ book.overdueDays }} days</td>
                            <td class="px-4 py-3 text-xs font-semibold">{{ formatPeso(book.estimatedFine) }}</td>
                            <td class="px-4 py-3"><StatusBadge :status="book.status" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AdminLayout>
</template>
