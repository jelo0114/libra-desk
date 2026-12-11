<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import SummaryCard from '@/Components/Borrower/SummaryCard.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { formatPeso, useAdminPrototype } from '@/Stores/borrowerPrototypeStore';
import { AlertTriangle, Bell, Receipt, Search, Users } from 'lucide-vue-next';

defineProps({ prototypeMode: { type: Boolean, default: false } });

const { allComputedBorrowings, sendBorrowingReminder } = useAdminPrototype();
const search = ref('');
const sortDesc = ref(true);

const overdueList = computed(() => {
    const q = search.value.trim().toLowerCase();
    return allComputedBorrowings.value
        .filter((b) => b.status === 'Overdue')
        .filter((b) => !q || b.borrowerName.toLowerCase().includes(q) || b.bookTitle.toLowerCase().includes(q))
        .sort((a, b) => (sortDesc.value ? b.overdueDays - a.overdueDays : a.overdueDays - b.overdueDays));
});

const summary = computed(() => ({
    total: overdueList.value.length,
    borrowers: new Set(overdueList.value.map((b) => b.borrowerId)).size,
    estimatedFines: overdueList.value.reduce((s, b) => s + b.estimatedFine, 0),
}));
</script>

<template>
    <Head title="Overdue Books" />

    <AdminLayout title="Overdue Books" :prototype-mode="prototypeMode">
        <div class="space-y-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <SummaryCard label="Total Overdue Books" :value="summary.total" :tone="summary.total > 0 ? 'danger' : 'default'"><template #icon><AlertTriangle class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Affected Borrowers" :value="summary.borrowers"><template #icon><Users class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Estimated Overdue Fines" :value="formatPeso(summary.estimatedFines)" tone="danger"><template #icon><Receipt class="h-4 w-4" /></template></SummaryCard>
            </div>

            <div class="flex flex-col sm:flex-row gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input v-model="search" type="text" placeholder="Search borrower or book..." class="w-full rounded-xl border border-stone-200 pl-9 pr-3 py-2 text-sm" />
                </div>
                <button type="button" @click="sortDesc = !sortDesc" class="rounded-xl border border-stone-200 px-3 py-2 text-xs font-semibold">
                    Sort Overdue Days: {{ sortDesc ? 'High → Low' : 'Low → High' }}
                </button>
            </div>

            <EmptyState v-if="overdueList.length === 0" title="No overdue books" />

            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Transaction ID</th>
                            <th class="px-4 py-3">Borrower</th>
                            <th class="px-4 py-3">Book Title</th>
                            <th class="px-4 py-3">Due Date</th>
                            <th class="px-4 py-3">Overdue Days</th>
                            <th class="px-4 py-3">Est. Fine</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="item in overdueList" :key="item.id">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-[#1B4332]">{{ item.id }}</td>
                            <td class="px-4 py-3 text-xs">{{ item.borrowerName }}</td>
                            <td class="px-4 py-3 text-xs font-medium">{{ item.bookTitle }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ item.dueDate }}</td>
                            <td class="px-4 py-3 text-xs font-semibold text-red-600">{{ item.overdueDays }} days</td>
                            <td class="px-4 py-3 text-xs font-semibold">{{ formatPeso(item.estimatedFine) }}</td>
                            <td class="px-4 py-3"><StatusBadge status="Overdue" /></td>
                            <td class="px-4 py-3 text-right">
                                <button type="button" @click="sendBorrowingReminder(item)" class="inline-flex items-center gap-1 rounded-lg bg-[#1B4332] px-2.5 py-1 text-xs font-semibold text-white">
                                    <Bell class="h-3 w-3" /> Send Reminder
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AdminLayout>
</template>
