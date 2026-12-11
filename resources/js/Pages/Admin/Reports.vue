<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import { formatPeso, useAdminPrototype } from '@/Stores/borrowerPrototypeStore';
import { Download, Printer } from 'lucide-vue-next';

defineProps({ prototypeMode: { type: Boolean, default: false } });

const { state, allComputedBorrowings } = useAdminPrototype();

const reportType = ref('Book Inventory Report');
const categoryFilter = ref('All');
const statusFilter = ref('All');

const reportRows = computed(() => {
    switch (reportType.value) {
        case 'Book Inventory Report':
            return state.books
                .filter((b) => categoryFilter.value === 'All' || b.category === categoryFilter.value)
                .map((b) => ({ ID: b.id, ISBN: b.isbn, Title: b.title, Category: b.category, Available: b.availableCopies, Total: b.totalCopies }));
        case 'Borrowing Report':
            return state.borrowingRequests
                .filter((r) => statusFilter.value === 'All' || r.status === statusFilter.value)
                .map((r) => ({ ID: r.id, Borrower: r.borrowerName, Book: r.bookTitle, Date: r.requestDate, Status: r.status }));
        case 'Return Report':
            return state.returnRequests.map((r) => ({ ID: r.id, Borrower: r.borrowerName, Book: r.bookTitle, Date: r.requestDate, Status: r.status }));
        case 'Overdue Books Report':
            return allComputedBorrowings.value
                .filter((b) => b.status === 'Overdue')
                .map((b) => ({ ID: b.id, Borrower: b.borrowerName, Book: b.bookTitle, Due: b.dueDate, OverdueDays: b.overdueDays, EstFine: formatPeso(b.estimatedFine) }));
        case 'Borrower Report':
            return state.borrowers.map((b) => ({ ID: b.id, Name: b.name, Email: b.email, Registered: b.registrationDate, Status: b.status }));
        case 'Fine Collection Report':
            return state.fines.map((f) => ({ ID: f.id, Borrower: f.borrowerName, Book: f.bookTitle, Amount: formatPeso(f.fineAmount), Status: f.paymentStatus }));
        default:
            return [];
    }
});

const headers = computed(() => (reportRows.value.length ? Object.keys(reportRows.value[0]) : []));

const printReport = () => window.print();

const exportCsv = () => {
    if (!reportRows.value.length) return;
    const cols = headers.value;
    const csv = [cols.join(','), ...reportRows.value.map((row) => cols.map((c) => `"${String(row[c] ?? '').replace(/"/g, '""')}"`).join(','))].join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `${reportType.value.toLowerCase().replace(/\s+/g, '_')}.csv`;
    a.click();
    URL.revokeObjectURL(url);
};
</script>

<template>
    <Head title="Reports" />

    <AdminLayout title="Reports" :prototype-mode="prototypeMode">
        <div class="space-y-6">
            <div class="flex flex-wrap items-end justify-between gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs print:hidden">
                <div class="flex flex-wrap gap-3">
                    <div>
                        <label class="block text-xs font-medium mb-1">Report Type</label>
                        <select v-model="reportType" class="rounded-xl border border-stone-200 px-3 py-2 text-sm">
                            <option>Book Inventory Report</option>
                            <option>Borrowing Report</option>
                            <option>Return Report</option>
                            <option>Overdue Books Report</option>
                            <option>Borrower Report</option>
                            <option>Fine Collection Report</option>
                        </select>
                    </div>
                    <div v-if="reportType === 'Book Inventory Report'">
                        <label class="block text-xs font-medium mb-1">Category</label>
                        <select v-model="categoryFilter" class="rounded-xl border border-stone-200 px-3 py-2 text-sm">
                            <option value="All">All</option>
                            <option v-for="c in state.categories" :key="c" :value="c">{{ c }}</option>
                        </select>
                    </div>
                </div>

                <div class="flex gap-2">
                    <button type="button" @click="printReport" class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 px-3.5 py-2 text-xs font-semibold hover:bg-stone-50">
                        <Printer class="h-4 w-4" /> Print Report
                    </button>
                    <button type="button" @click="exportCsv" class="inline-flex items-center gap-1.5 rounded-xl bg-[#1B4332] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#40916C]">
                        <Download class="h-4 w-4" /> Export CSV
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs">
                <h2 class="font-serif text-lg font-semibold text-[#1B4332] mb-4">{{ reportType }}</h2>
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-100 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th v-for="h in headers" :key="h" class="px-3 py-2.5">{{ h }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="(row, idx) in reportRows" :key="idx">
                            <td v-for="h in headers" :key="h" class="px-3 py-2.5 text-xs">{{ row[h] }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AdminLayout>
</template>
