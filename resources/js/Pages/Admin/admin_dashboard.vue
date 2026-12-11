<script setup>
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import SummaryCard from '@/Components/Borrower/SummaryCard.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import { formatPeso, useAdminPrototype } from '@/Stores/borrowerPrototypeStore';
import {
    Activity,
    AlertTriangle,
    BookCheck,
    BookCopy,
    BookOpen,
    ClipboardList,
    FileBarChart2,
    FolderPlus,
    Plus,
    Receipt,
    Undo2,
    Users,
} from 'lucide-vue-next';

const props = defineProps({
    admin: { type: Object, default: null },
    prototypeMode: { type: Boolean, default: false },
});

const page = usePage();
const {
    state,
    adminSummary,
    allComputedBorrowings,
    approveBorrowRequest,
    rejectBorrowRequest,
} = useAdminPrototype();

const basePrefix = computed(() =>
    props.prototypeMode || page.url.startsWith('/prototype/admin_dashboard')
        ? '/prototype/admin_dashboard'
        : '/admin_dashboard'
);

const greetingName = computed(() => props.admin?.name || state.adminProfile.name);
const chartRange = ref('7d');
const detailReq = ref(null);
const rejectTarget = ref(null);
const rejectReason = ref('');

const trendData = computed(() =>
    chartRange.value === '30d'
        ? [
              { label: 'Wk 1', borrowed: 14, returned: 11 },
              { label: 'Wk 2', borrowed: 18, returned: 15 },
              { label: 'Wk 3', borrowed: 12, returned: 14 },
              { label: 'Wk 4', borrowed: 21, returned: 17 },
          ]
        : [
              { label: 'Mon', borrowed: 4, returned: 3 },
              { label: 'Tue', borrowed: 6, returned: 4 },
              { label: 'Wed', borrowed: 3, returned: 5 },
              { label: 'Thu', borrowed: 7, returned: 4 },
              { label: 'Fri', borrowed: 5, returned: 6 },
          ]
);

const categoryStats = computed(() => {
    const counts = {};
    state.books.forEach((b) => {
        counts[b.category] = (counts[b.category] || 0) + (b.totalCopies - b.availableCopies + 1);
    });
    const max = Math.max(1, ...Object.values(counts));
    return Object.entries(counts).map(([name, count]) => ({
        name,
        count,
        pct: Math.round((count / max) * 100),
    }));
});

const availabilityRatio = computed(() => {
    const total = Math.max(1, state.books.reduce((s, b) => s + b.totalCopies, 0));
    const avail = state.books.reduce((s, b) => s + b.availableCopies, 0);
    return {
        total,
        avail,
        borrowed: total - avail,
        availPct: Math.round((avail / total) * 100),
    };
});

const confirmReject = () => {
    if (rejectTarget.value) {
        rejectBorrowRequest(rejectTarget.value.id, rejectReason.value);
        rejectTarget.value = null;
        rejectReason.value = '';
    }
};
</script>

<template>
    <Head title="Admin Dashboard" />

    <AdminLayout title="Dashboard" :prototype-mode="prototypeMode">
        <div class="space-y-6">
            <!-- Welcome & Quick Actions -->
            <section class="rounded-2xl bg-[#1B4332] p-6 sm:p-7 text-white shadow-sm">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-[#D8F3DC]">
                            Libra Desk &middot; Administrator Overview
                        </p>
                        <h2 class="mt-1 font-serif text-2xl sm:text-3xl font-semibold">
                            Welcome, {{ greetingName }}
                        </h2>
                        <p class="mt-1.5 max-w-2xl text-sm text-[#D8F3DC]/85">
                            Monitor circulation activity, review pending requests, and manage library inventory from one unified workspace.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <Link :href="`${basePrefix}/books`" class="inline-flex items-center gap-1.5 rounded-xl bg-[#D8F3DC] px-3 py-2 text-xs font-semibold text-[#1B4332] hover:bg-white">
                            <Plus class="h-3.5 w-3.5" /> Add Book
                        </Link>
                        <Link :href="`${basePrefix}/categories`" class="inline-flex items-center gap-1.5 rounded-xl bg-white/15 px-3 py-2 text-xs font-semibold text-white hover:bg-white/25">
                            <FolderPlus class="h-3.5 w-3.5" /> Add Category
                        </Link>
                        <Link :href="`${basePrefix}/requests`" class="inline-flex items-center gap-1.5 rounded-xl bg-white/15 px-3 py-2 text-xs font-semibold text-white hover:bg-white/25">
                            <ClipboardList class="h-3.5 w-3.5" /> Review Requests
                        </Link>
                        <Link :href="`${basePrefix}/returns`" class="inline-flex items-center gap-1.5 rounded-xl bg-white/15 px-3 py-2 text-xs font-semibold text-white hover:bg-white/25">
                            <Undo2 class="h-3.5 w-3.5" /> Process Returns
                        </Link>
                        <Link :href="`${basePrefix}/reports`" class="inline-flex items-center gap-1.5 rounded-xl bg-white/15 px-3 py-2 text-xs font-semibold text-white hover:bg-white/25">
                            <FileBarChart2 class="h-3.5 w-3.5" /> Generate Report
                        </Link>
                    </div>
                </div>
            </section>

            <!-- 8 Summary Cards -->
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <SummaryCard label="Total Books" :value="adminSummary.totalBooks">
                    <template #icon><BookOpen class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard label="Available Books" :value="adminSummary.availableBooks">
                    <template #icon><BookCheck class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard label="Borrowed Books" :value="adminSummary.borrowedBooks">
                    <template #icon><BookCopy class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard label="Overdue Books" :value="adminSummary.overdueBooks" :tone="adminSummary.overdueBooks > 0 ? 'danger' : 'default'">
                    <template #icon><AlertTriangle class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard label="Total Borrowers" :value="adminSummary.totalBorrowers">
                    <template #icon><Users class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard label="Pending Requests" :value="adminSummary.pendingBorrowingRequests" tone="warning">
                    <template #icon><ClipboardList class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard label="Pending Returns" :value="adminSummary.pendingReturnRequests" tone="warning">
                    <template #icon><Undo2 class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard label="Outstanding Fines" :value="formatPeso(adminSummary.outstandingFines)" :tone="adminSummary.outstandingFines > 0 ? 'danger' : 'default'">
                    <template #icon><Receipt class="h-4 w-4" /></template>
                </SummaryCard>
            </section>

            <!-- 4 Lightweight Charts -->
            <section class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- Borrowing & Return Trends Bar Chart -->
                <div class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-serif text-base font-semibold text-[#1F2937]">Borrowing & Return Trends</h3>
                        <select v-model="chartRange" class="rounded-lg border border-stone-200 px-2 py-1 text-xs">
                            <option value="7d">Last 7 Days</option>
                            <option value="30d">Last 30 Days</option>
                        </select>
                    </div>
                    <div class="flex items-end justify-around h-40 gap-3 pt-4 border-b border-stone-100">
                        <div v-for="bar in trendData" :key="bar.label" class="flex flex-col items-center gap-1 flex-1">
                            <div class="flex items-end gap-1 h-28">
                                <div class="w-4 rounded-t bg-[#1B4332]" :style="{ height: `${Math.min(100, bar.borrowed * 4.5)}%` }" :title="`Borrowed: ${bar.borrowed}`" />
                                <div class="w-4 rounded-t bg-[#40916C]" :style="{ height: `${Math.min(100, bar.returned * 4.5)}%` }" :title="`Returned: ${bar.returned}`" />
                            </div>
                            <span class="text-[11px] text-gray-500">{{ bar.label }}</span>
                        </div>
                    </div>
                    <div class="mt-3 flex items-center gap-4 text-xs text-gray-500">
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-xs bg-[#1B4332]" /> Borrowed</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-xs bg-[#40916C]" /> Returned</span>
                    </div>
                </div>

                <!-- Book Availability Donut Chart -->
                <div class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs">
                    <h3 class="font-serif text-base font-semibold text-[#1F2937] mb-4">Book Availability</h3>
                    <div class="flex items-center justify-around gap-6">
                        <div class="relative h-36 w-36">
                            <svg viewBox="0 0 36 36" class="h-full w-full -rotate-90">
                                <circle cx="18" cy="18" r="15.9" fill="none" stroke="#E5E7EB" stroke-width="3.5" />
                                <circle
                                    cx="18"
                                    cy="18"
                                    r="15.9"
                                    fill="none"
                                    stroke="#1B4332"
                                    stroke-width="3.5"
                                    :stroke-dasharray="`${availabilityRatio.availPct}, 100`"
                                />
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center">
                                <span class="font-serif text-xl font-semibold text-[#1B4332]">{{ availabilityRatio.availPct }}%</span>
                                <span class="text-[10px] text-gray-500">Available</span>
                            </div>
                        </div>
                        <div class="space-y-2 text-xs">
                            <p><span class="font-semibold text-[#1B4332]">{{ availabilityRatio.avail }}</span> Available Copies</p>
                            <p><span class="font-semibold text-amber-700">{{ availabilityRatio.borrowed }}</span> Borrowed Copies</p>
                            <p><span class="font-semibold text-gray-600">{{ availabilityRatio.total }}</span> Total Copies</p>
                        </div>
                    </div>
                </div>

                <!-- Most Borrowed Categories -->
                <div class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs">
                    <h3 class="font-serif text-base font-semibold text-[#1F2937] mb-4">Most Borrowed Categories</h3>
                    <div class="space-y-3">
                        <div v-for="cat in categoryStats" :key="cat.name">
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-medium text-[#1F2937]">{{ cat.name }}</span>
                                <span class="text-gray-500">{{ cat.count }}</span>
                            </div>
                            <div class="h-2 w-full rounded-full bg-stone-100">
                                <div class="h-full rounded-full bg-[#40916C]" :style="{ width: `${cat.pct}%` }" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Borrower Registration Growth Line Chart -->
                <div class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs">
                    <h3 class="font-serif text-base font-semibold text-[#1F2937] mb-4">Borrower Registration Growth</h3>
                    <svg viewBox="0 0 300 110" class="w-full h-36">
                        <polyline
                            fill="none"
                            stroke="#1B4332"
                            stroke-width="2.5"
                            points="15,90 85,72 155,58 225,38 285,22"
                        />
                        <circle cx="15" cy="90" r="3.5" fill="#40916C" />
                        <circle cx="85" cy="72" r="3.5" fill="#40916C" />
                        <circle cx="155" cy="58" r="3.5" fill="#40916C" />
                        <circle cx="225" cy="38" r="3.5" fill="#40916C" />
                        <circle cx="285" cy="22" r="3.5" fill="#40916C" />
                    </svg>
                    <div class="flex justify-between text-[11px] text-gray-500 px-2">
                        <span>Jan</span><span>Feb</span><span>Mar</span><span>Apr</span><span>May</span>
                    </div>
                </div>
            </section>

            <!-- Recent Borrowing Requests -->
            <section class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-serif text-base font-semibold text-[#1F2937]">Recent Borrowing Requests</h3>
                    <Link :href="`${basePrefix}/requests`" class="text-xs font-semibold text-[#40916C] hover:text-[#1B4332]">
                        View All
                    </Link>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-stone-100 text-xs font-semibold uppercase text-gray-500">
                            <tr>
                                <th class="py-2.5 pr-4">Request ID</th>
                                <th class="py-2.5 pr-4">Borrower</th>
                                <th class="py-2.5 pr-4">Book Title</th>
                                <th class="py-2.5 pr-4">Date</th>
                                <th class="py-2.5 pr-4">Status</th>
                                <th class="py-2.5 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            <tr v-for="req in state.borrowingRequests.slice(0, 5)" :key="req.id">
                                <td class="py-3 pr-4 font-mono text-xs font-semibold text-[#1B4332]">{{ req.id }}</td>
                                <td class="py-3 pr-4 text-xs">{{ req.borrowerName }}</td>
                                <td class="py-3 pr-4 text-xs font-medium">{{ req.bookTitle }}</td>
                                <td class="py-3 pr-4 text-xs text-gray-500">{{ req.requestDate }}</td>
                                <td class="py-3 pr-4"><StatusBadge :status="req.status" /></td>
                                <td class="py-3 text-right space-x-1.5">
                                    <button type="button" @click="detailReq = req" class="rounded-lg border border-stone-200 px-2 py-1 text-xs font-semibold hover:bg-stone-50">View</button>
                                    <button v-if="req.status === 'Pending'" type="button" @click="approveBorrowRequest(req.id)" class="rounded-lg bg-[#1B4332] px-2 py-1 text-xs font-semibold text-white hover:bg-[#40916C]">Approve</button>
                                    <button v-if="req.status === 'Pending'" type="button" @click="rejectTarget = req" class="rounded-lg bg-red-600 px-2 py-1 text-xs font-semibold text-white hover:bg-red-700">Reject</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Upcoming Due Dates & Recent Activities -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <section class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs">
                    <h3 class="font-serif text-base font-semibold text-[#1F2937] mb-4">Upcoming Due Dates</h3>
                    <div class="space-y-2.5">
                        <div v-for="b in allComputedBorrowings" :key="b.id" class="flex items-center justify-between rounded-xl border border-stone-100 bg-[#F8F5EE]/60 p-3 text-xs">
                            <div>
                                <p class="font-semibold text-[#1F2937]">{{ b.bookTitle }}</p>
                                <p class="text-gray-500">{{ b.borrowerName }} &middot; Due {{ b.dueDate }} ({{ b.remainingDays < 0 ? `${Math.abs(b.remainingDays)}d overdue` : `${b.remainingDays}d left` }})</p>
                            </div>
                            <StatusBadge :status="b.status" />
                        </div>
                    </div>
                </section>

                <section class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-serif text-base font-semibold text-[#1F2937]">Recent Activities</h3>
                        <Link :href="`${basePrefix}/activity-logs`" class="text-xs font-semibold text-[#40916C]">View Logs</Link>
                    </div>
                    <div class="space-y-2.5">
                        <div v-for="log in state.activityLogs.slice(0, 4)" :key="log.id" class="flex items-start gap-2.5 rounded-xl border border-stone-100 bg-[#F8F5EE]/60 p-3 text-xs">
                            <Activity class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#40916C]" />
                            <div class="flex-1">
                                <p class="font-semibold text-[#1F2937]">{{ log.action }}</p>
                                <p class="text-gray-600">{{ log.description }}</p>
                            </div>
                            <span class="text-[11px] text-gray-400">{{ log.timestamp }}</span>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <ConfirmModal
            :open="!!detailReq"
            :title="`Request ${detailReq?.id}`"
            :message="`${detailReq?.borrowerName} requested '${detailReq?.bookTitle}' on ${detailReq?.requestDate}. Status: ${detailReq?.status}. ${detailReq?.notes || ''}`"
            confirm-label="Close"
            @close="detailReq = null"
            @confirm="detailReq = null"
        />

        <div v-if="rejectTarget" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="font-serif text-lg font-semibold text-[#1F2937]">Reject Request {{ rejectTarget.id }}</h3>
                <textarea v-model="rejectReason" rows="3" placeholder="Enter rejection reason..." class="mt-3 w-full rounded-xl border border-stone-200 p-3 text-sm focus:border-[#40916C] focus:outline-none" />
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" @click="rejectTarget = null" class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-semibold">Cancel</button>
                    <button type="button" @click="confirmReject" class="rounded-xl bg-red-600 px-4 py-2 text-xs font-semibold text-white">Reject</button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
