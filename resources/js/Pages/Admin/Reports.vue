<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import { Download, Printer } from 'lucide-vue-next';
import fallbackLogo from '../../../../image/Magellan Logo.png';

const props = defineProps({
    prototypeMode: { type: Boolean, default: false },
    categories: { type: Array, default: () => [] },
    reportType: { type: String, default: 'Book Inventory Report' },
    generatedAt: { type: String, default: '' },
    reports: { type: Object, default: () => ({}) },
    reportSettings: { type: Object, default: () => ({}) },
    libraryInformation: { type: Object, default: () => ({}) },
});

const reportType = ref(props.reportType);
const categoryFilter = ref('All');
const statusFilter = ref('All');
const startDate = ref('');
const endDate = ref('');
const reportLoading = ref(false);
const reportLoadError = ref('');
const isPrinting = ref(false);
const isExporting = ref(false);
const reportActionError = ref('');
const dateRangeError = computed(() =>
    startDate.value && endDate.value && startDate.value > endDate.value
        ? 'Start date must be on or before the end date.'
        : ''
);

watch(reportType, (selectedType) => {
    statusFilter.value = 'All';
    if (props.prototypeMode) return;

    reportLoading.value = true;
    reportLoadError.value = '';
    reportActionError.value = '';
    router.get('/admin_dashboard/reports', { reportType: selectedType }, {
        only: ['reports'],
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onError: () => {
            reportLoadError.value = 'Unable to load the selected report. Please try again.';
        },
        onFinish: () => {
            reportLoading.value = false;
        },
    });
});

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
    if (dateRangeError.value || isPrinting.value || reportLoading.value) return;
    isPrinting.value = true;
    document.getElementById('libra-report-print-settings')?.remove();
    const printSettings = document.createElement('style');
    printSettings.id = 'libra-report-print-settings';
    printSettings.textContent = `@page { size: ${props.reportSettings.paperSize || 'A4'} ${(props.reportSettings.orientation || 'Portrait').toLowerCase()}; margin: 14mm; }`;
    document.head.appendChild(printSettings);
    window.addEventListener('afterprint', () => printSettings.remove(), { once: true });
    try {
        await document.fonts.ready;
        window.print();
    } catch {
        reportActionError.value = 'Unable to prepare the report for printing.';
        printSettings.remove();
    } finally {
        isPrinting.value = false;
    }
};

const exportCsv = () => {
    if (dateRangeError.value || !reportRows.value.length || isExporting.value || reportLoading.value) return;
    isExporting.value = true;
    reportActionError.value = '';
    try {
        const cols = headers.value;
        const csvLines = [
            `"${String(props.reportSettings.header || 'Libra Desk').replace(/"/g, '""')}"`,
            `"${String(props.libraryInformation.name || '').replace(/"/g, '""')}"`,
            `"${String(props.libraryInformation.address || '').replace(/"/g, '""')}"`,
            `"Generated: ${props.generatedAt}"`,
            '',
            cols.map((c) => `"${c}"`).join(','),
            ...reportRows.value.map((row) => cols.map((c) => `"${String(row[c] ?? '').replace(/"/g, '""')}"`).join(',')),
        ];
        if (props.reportSettings.showSignatureSection) {
            csvLines.push('', `"Librarian's Signature: ___________________________"`);
            if (props.reportSettings.librarianName) csvLines.push(`"${String(props.reportSettings.librarianName).replace(/"/g, '""')}"`);
        }
        const blob = new Blob([csvLines.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `libra_desk_${reportType.value.toLowerCase().replace(/\s+/g, '_')}.csv`;
        a.click();
        window.setTimeout(() => URL.revokeObjectURL(url), 1000);
    } catch {
        reportActionError.value = 'Unable to generate the report export.';
    } finally {
        window.setTimeout(() => { isExporting.value = false; }, 500);
    }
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
                    <button type="button" @click="printReport" :disabled="!!dateRangeError || isPrinting || reportLoading" class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 px-3.5 py-2 text-xs font-semibold hover:bg-stone-50 disabled:cursor-not-allowed disabled:opacity-50">
                        <Printer class="h-4 w-4" /> {{ isPrinting ? 'Preparing...' : 'Print Report' }}
                    </button>
                    <button type="button" @click="exportCsv" :disabled="!reportRows.length || !!dateRangeError || isExporting || reportLoading" class="inline-flex items-center gap-1.5 rounded-xl bg-[#1B4332] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#40916C] disabled:opacity-50">
                        <Download class="h-4 w-4" /> {{ isExporting ? 'Preparing...' : 'Export CSV' }}
                    </button>
                </div>
            </div>
            <p v-if="dateRangeError" role="alert" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ dateRangeError }}</p>
            <p v-if="reportActionError" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ reportActionError }}</p>
            <p v-if="reportLoadError" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ reportLoadError }}</p>

            <div class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white p-6 sm:p-8 shadow-xs print:border-0 print:shadow-none">
                <div class="text-center border-b border-stone-200 pb-4 mb-6">
                    <img v-if="reportSettings.showLibraryLogo" :src="reportSettings.logoUrl || fallbackLogo" alt="Library logo" class="mx-auto mb-2 h-12 max-w-36 object-contain print:h-10" />
                    <h1 class="font-serif text-2xl font-bold tracking-tight text-[#1B4332]">{{ reportSettings.header || 'Libra Desk' }}</h1>
                    <p v-if="libraryInformation.address" class="text-xs text-gray-500 mt-0.5">{{ libraryInformation.address }}</p>
                    <p v-if="libraryInformation.contactNumber || libraryInformation.email" class="text-xs text-gray-500">{{ [libraryInformation.contactNumber, libraryInformation.email].filter(Boolean).join(' · ') }}</p>
                    <h2 class="mt-3 font-serif text-lg font-semibold text-[#1F2937]">{{ reportType }}</h2>
                    <p class="text-xs text-gray-500 mt-1">Generated: {{ generatedAt }}</p>
                </div>

                <p v-if="reportLoading" role="status" class="py-10 text-center text-sm text-gray-500">
                    Loading {{ reportType.toLowerCase() }}...
                </p>
                <p v-else-if="!reportRows.length" class="py-10 text-center text-sm text-gray-500">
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

                <div v-if="reportSettings.showSignatureSection" class="mt-12 pt-6 border-t border-stone-200 flex justify-end">
                    <div class="w-64 text-center">
                        <div class="border-b border-gray-400 h-10"></div>
                        <p class="mt-1.5 text-xs font-semibold text-[#1F2937]">{{ reportSettings.librarianName || 'Librarian' }}</p>
                        <p class="text-[11px] text-gray-500">Signature Over Printed Name &amp; Date</p>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
