<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import { Download, Printer } from 'lucide-vue-next';

const props = defineProps({
    prototypeMode: { type: Boolean, default: false },
    categories: { type: Array, default: () => [] },
    generatedAt: { type: String, default: '' },
    reports: { type: Object, default: () => ({}) },
});

const reportType = ref('Book Inventory Report');
const categoryFilter = ref('All');
const statusFilter = ref('All');
const startDate = ref('');
const endDate = ref('');

const reportRows = computed(() => {
    const rows = props.reports[reportType.value] || [];
    return rows
        .filter((row) => {
            if (categoryFilter.value !== 'All' && row.Category && row.Category !== categoryFilter.value) {
                return false;
            }
            if (statusFilter.value !== 'All' && row.Status && row.Status.toLowerCase() !== statusFilter.value.toLowerCase()) {
                return false;
            }
            if (startDate.value && row._date && row._date < startDate.value) {
                return false;
            }
            if (endDate.value && row._date && row._date > endDate.value) {
                return false;
            }
            return true;
        })
        .map(({ _date, ...rest }) => rest);
});

const headers = computed(() => (reportRows.value.length ? Object.keys(reportRows.value[0]) : []));

const availableStatuses = computed(() => {
    const rows = props.reports[reportType.value] || [];
    return [...new Set(rows.map((r) => r.Status).filter(Boolean))];
});

const printReport = async () => {
    await document.fonts.ready;
    window.print();
};

const exportCsv = () => {
    if (!reportRows.value.length) return;
    const cols = headers.value;
    const csvLines = [
        `"Libra Desk - ${reportType.value}"`,
        `"Generated: ${props.generatedAt}"`,
        '',
        cols.map((c) => `"${c}"`).join(','),
        ...reportRows.value.map((row) => cols.map((c) => `"${String(row[c] ?? '').replace(/"/g, '""')}"`).join(',')),
        '',
        '"Librarian\'s Signature: ___________________________"',
    ];
    const blob = new Blob([csvLines.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `libra_desk_${reportType.value.toLowerCase().replace(/\s+/g, '_')}.csv`;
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
                        <select v-model="reportType" @change="statusFilter = 'All'" class="rounded-xl border border-stone-200 px-3 py-2 text-sm">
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
                            <option v-for="c in categories" :key="c" :value="c">{{ c }}</option>
                        </select>
                    </div>
                    <div v-if="availableStatuses.length">
                        <label class="block text-xs font-medium mb-1">Status</label>
                        <select v-model="statusFilter" class="rounded-xl border border-stone-200 px-3 py-2 text-sm">
                            <option value="All">All</option>
                            <option v-for="s in availableStatuses" :key="s" :value="s">{{ s }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Start Date</label>
                        <input v-model="startDate" type="date" class="rounded-xl border border-stone-200 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">End Date</label>
                        <input v-model="endDate" type="date" class="rounded-xl border border-stone-200 px-3 py-2 text-sm" />
                    </div>
                </div>

                <div class="flex gap-2">
                    <button type="button" @click="printReport" class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 px-3.5 py-2 text-xs font-semibold hover:bg-stone-50">
                        <Printer class="h-4 w-4" /> Print Report
                    </button>
                    <button type="button" @click="exportCsv" :disabled="!reportRows.length" class="inline-flex items-center gap-1.5 rounded-xl bg-[#1B4332] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#40916C] disabled:opacity-50">
                        <Download class="h-4 w-4" /> Export CSV
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white p-6 sm:p-8 shadow-xs print:border-0 print:shadow-none">
                <div class="text-center border-b border-stone-200 pb-4 mb-6">
                    <h1 class="font-serif text-2xl font-bold tracking-tight text-[#1B4332]">Libra Desk</h1>
                    <p class="text-xs text-gray-500 mt-0.5">Your Gateway to Knowledge.</p>
                    <h2 class="mt-3 font-serif text-lg font-semibold text-[#1F2937]">{{ reportType }}</h2>
                    <p class="text-xs text-gray-500 mt-1">Generated: {{ generatedAt }}</p>
                </div>

                <p v-if="!reportRows.length" class="py-10 text-center text-sm text-gray-500">
                    No records match the selected filters.
                </p>

                <table v-else class="w-full text-left text-sm border-collapse">
                    <thead class="border-b-2 border-stone-200 bg-[#F8F5EE] text-xs font-semibold uppercase text-gray-600">
                        <tr>
                            <th v-for="h in headers" :key="h" class="px-3 py-2.5 whitespace-nowrap">{{ h }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="(row, idx) in reportRows" :key="idx" class="hover:bg-[#F8F5EE]/40">
                            <td v-for="h in headers" :key="h" class="px-3 py-2.5 text-xs text-[#1F2937]">{{ row[h] }}</td>
                        </tr>
                    </tbody>
                </table>

                <div class="mt-12 pt-6 border-t border-stone-200 flex justify-end">
                    <div class="w-64 text-center">
                        <div class="border-b border-gray-400 h-10"></div>
                        <p class="mt-1.5 text-xs font-semibold text-[#1F2937]">Librarian's Signature</p>
                        <p class="text-[11px] text-gray-500">Signature Over Printed Name &amp; Date</p>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
