<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import SummaryCard from '@/Components/Borrower/SummaryCard.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import { useCategorySynchronization } from '@/Composables/useCategorySynchronization';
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
    admin: { type: Object, required: true },
    summary: { type: Object, required: true },
    chartRange: { type: String, required: true },
    trendData: { type: Array, required: true },
    availability: { type: Object, required: true },
    categoryStats: { type: Array, required: true },
    registrationGrowth: { type: Array, required: true },
    recentRequests: { type: Array, required: true },
    activeBorrowings: { type: Array, required: true },
    pendingReturns: { type: Array, required: true },
    recentActivities: { type: Array, required: true },
    prototypeMode: { type: Boolean, default: false },
});

const page = usePage();
const { categories: synchronizedCategories } = useCategorySynchronization({
    endpoint: '/admin_dashboard/categories/options',
    initialCategories: props.categoryStats,
});

const basePrefix = computed(() =>
    props.prototypeMode || page.url.startsWith('/prototype/admin_dashboard')
        ? '/prototype/admin_dashboard'
        : '/admin_dashboard'
);

const greetingName = computed(() => props.admin.name);
const chartRange = ref(props.chartRange);
const categoryStats = computed(() => {
    const categoryNames = new Map(
        synchronizedCategories.value.map((category) => [String(category.id), category.name]),
    );

    return props.categoryStats.map((category) => ({
        ...category,
        name: categoryNames.get(String(category.id)) ?? category.name,
    }));
});
const detailReq = ref(null);
const approveTarget = ref(null);
const rejectTarget = ref(null);
const rejectReason = ref('');
const rejectError = ref('');
const actionError = ref('');
const rejectConfirmOpen = ref(false);
const processingAction = ref(null);

watch(() => props.chartRange, (value) => {
    chartRange.value = value;
});

const maxTrendValue = computed(() =>
    Math.max(1, ...props.trendData.flatMap((day) => [day.borrowed, day.returned]))
);

const maxCategoryCount = computed(() =>
    Math.max(1, ...categoryStats.value.map((category) => category.count))
);

const availabilityRatio = computed(() => {
    const total = props.availability.total;
    const avail = props.availability.available;
    return {
        total,
        avail,
        borrowed: props.availability.borrowed,
        reserved: props.availability.reserved,
        damaged: props.availability.damaged,
        availPct: total === 0 ? 0 : Math.round((avail / total) * 100),
    };
});

const registrationPoints = computed(() => {
    const counts = props.registrationGrowth.map((month) => month.count);
    const max = Math.max(1, ...counts);

    return props.registrationGrowth.map((month, index) => ({
        ...month,
        x: props.registrationGrowth.length < 2
            ? 150
            : 15 + (index * 270) / (props.registrationGrowth.length - 1),
        y: 90 - (month.count / max) * 68,
    }));
});

const registrationPolyline = computed(() =>
    registrationPoints.value.map((point) => `${point.x},${point.y}`).join(' ')
);

const formatPeso = (amount) =>
    `₱${Number(amount || 0).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })}`;

const formatDate = (value) => {
    if (!value) return '—';
    return new Date(value.replace(' ', 'T')).toLocaleDateString('en-PH', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};

const updateChartRange = () => {
    router.get(
        basePrefix.value,
        { range: chartRange.value },
        { only: ['chartRange', 'trendData'], preserveState: true, preserveScroll: true, replace: true }
    );
};

const submitDashboardAction = (key, url, data = {}, onSuccess = null, onError = null) => {
    processingAction.value = key;
    const options = {
        onFinish: () => {
            processingAction.value = null;
        },
    };

    if (onSuccess) options.onSuccess = onSuccess;
    if (onError) options.onError = onError;

    router.post(url, data, options);
};

const confirmApprove = () => {
    if (!approveTarget.value || processingAction.value) return;
    const target = approveTarget.value;
    actionError.value = '';
    submitDashboardAction(
        `request-${target.id}`,
        `${basePrefix.value}/requests/${target.id}/approve`,
        {},
        () => { approveTarget.value = null; },
        (errors) => { actionError.value = Object.values(errors)[0] || 'Unable to approve this request.'; }
    );
};

const prepareReject = () => {
    if (!rejectTarget.value) return;
    if (!rejectReason.value.trim()) {
        rejectError.value = 'Enter a rejection reason.';
        return;
    }
    rejectConfirmOpen.value = true;
};

const confirmReject = () => {
    if (!rejectTarget.value || !rejectReason.value.trim() || processingAction.value) return;

    submitDashboardAction(
        `request-${rejectTarget.value.id}`,
        `${basePrefix.value}/requests/${rejectTarget.value.id}/reject`,
        { reason: rejectReason.value.trim() },
        () => {
            rejectConfirmOpen.value = false;
            rejectTarget.value = null;
            rejectReason.value = '';
            rejectError.value = '';
        },
        (errors) => {
            rejectError.value = errors.reason || '';
        }
    );
};

</script>

<template>
    <Head title="Admin Dashboard" />

    <AdminLayout title="Dashboard" :prototype-mode="props.prototypeMode">
        <div class="space-y-6">
            <div
                v-if="page.props.flash?.status"
                role="status"
                class="rounded-xl border border-[#40916C]/30 bg-white px-4 py-3 text-sm font-medium text-[#1B4332]"
            >
                {{ page.props.flash.status }}
            </div>
            <div
                v-if="page.props.errors?.request || page.props.errors?.book || page.props.errors?.returnRequest"
                role="alert"
                class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
            >
                {{ page.props.errors.request || page.props.errors.book || page.props.errors.returnRequest }}
            </div>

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
                        <a href="#recent-requests" class="inline-flex items-center gap-1.5 rounded-xl bg-white/15 px-3 py-2 text-xs font-semibold text-white hover:bg-white/25">
                            <ClipboardList class="h-3.5 w-3.5" /> Review Requests
                        </a>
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
                <SummaryCard label="Total Books" :value="props.summary.totalBooks">
                    <template #icon><BookOpen class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard label="Available Books" :value="props.summary.availableBooks">
                    <template #icon><BookCheck class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard label="Borrowed Books" :value="props.summary.borrowedBooks">
                    <template #icon><BookCopy class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard label="Overdue Books" :value="props.summary.overdueBooks" :tone="props.summary.overdueBooks > 0 ? 'danger' : 'default'">
                    <template #icon><AlertTriangle class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard label="Total Borrowers" :value="props.summary.totalBorrowers">
                    <template #icon><Users class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard label="Pending Requests" :value="props.summary.pendingBorrowingRequests" tone="warning">
                    <template #icon><ClipboardList class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard label="Pending Returns" :value="props.summary.pendingReturnRequests" tone="warning">
                    <template #icon><Undo2 class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard label="Outstanding Fines" :value="formatPeso(props.summary.outstandingFines)" :tone="props.summary.outstandingFines > 0 ? 'danger' : 'default'">
                    <template #icon><Receipt class="h-4 w-4" /></template>
                </SummaryCard>
            </section>

            <!-- 4 Lightweight Charts -->
            <section class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- Borrowing & Return Trends Bar Chart -->
                <div class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-serif text-base font-semibold text-[#1F2937]">Borrowing & Return Trends</h3>
                        <select v-model="chartRange" @change="updateChartRange" class="rounded-lg border border-stone-200 px-2 py-1 text-xs">
                            <option value="7d">Last 7 Days</option>
                            <option value="30d">Last 30 Days</option>
                        </select>
                    </div>
                    <div class="overflow-x-auto border-b border-stone-100">
                        <div
                            :class="[
                                'flex h-40 items-end justify-around gap-3 pt-4',
                                chartRange === '30d' ? 'min-w-[52rem]' : 'min-w-0',
                            ]"
                        >
                        <div v-for="bar in props.trendData" :key="bar.date" class="flex min-w-0 flex-1 flex-col items-center gap-1">
                            <div class="flex items-end gap-1 h-28">
                                <div class="w-3 rounded-t bg-[#1B4332] sm:w-4" :style="{ height: `${(bar.borrowed / maxTrendValue) * 100}%` }" :title="`Borrowed: ${bar.borrowed}`" />
                                <div class="w-3 rounded-t bg-[#40916C] sm:w-4" :style="{ height: `${(bar.returned / maxTrendValue) * 100}%` }" :title="`Returned: ${bar.returned}`" />
                            </div>
                            <span class="text-[11px] text-gray-500">{{ bar.label }}</span>
                        </div>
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
                            <p><span class="font-semibold text-amber-700">{{ availabilityRatio.borrowed }}</span> Active Borrowings</p>
                            <p><span class="font-semibold text-[#40916C]">{{ availabilityRatio.reserved }}</span> Reserved Copies</p>
                            <p><span class="font-semibold text-gray-600">{{ availabilityRatio.damaged }}</span> Damaged Copies</p>
                            <p><span class="font-semibold text-gray-600">{{ availabilityRatio.total }}</span> Total Copies</p>
                        </div>
                    </div>
                </div>

                <!-- Most Borrowed Categories -->
                <div class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs">
                    <h3 class="font-serif text-base font-semibold text-[#1F2937] mb-4">Most Borrowed Categories</h3>
                    <div class="space-y-3">
                        <div v-for="cat in categoryStats" :key="cat.id">
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-medium text-[#1F2937]">{{ cat.name }}</span>
                                <span class="text-gray-500">{{ cat.count }}</span>
                            </div>
                            <div class="h-2 w-full rounded-full bg-stone-100">
                                <div class="h-full rounded-full bg-[#40916C]" :style="{ width: `${(cat.count / maxCategoryCount) * 100}%` }" />
                            </div>
                        </div>
                        <p v-if="categoryStats.length === 0" class="text-sm text-gray-500">No borrowing activity yet.</p>
                    </div>
                </div>

                <!-- Borrower Registration Growth Line Chart -->
                <div class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs">
                    <h3 class="font-serif text-base font-semibold text-[#1F2937] mb-4">Borrower Registration Growth</h3>
                    <svg viewBox="0 0 300 110" class="w-full h-36">
                        <polyline fill="none" stroke="#1B4332" stroke-width="2.5" :points="registrationPolyline" />
                        <circle
                            v-for="point in registrationPoints"
                            :key="point.label"
                            :cx="point.x"
                            :cy="point.y"
                            r="3.5"
                            fill="#40916C"
                        />
                    </svg>
                    <div class="flex justify-between text-[11px] text-gray-500 px-2">
                        <span v-for="month in props.registrationGrowth" :key="month.label">{{ month.label }}</span>
                    </div>
                </div>
            </section>

            <!-- Recent Borrowing Requests -->
            <section id="recent-requests" class="scroll-mt-24 rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-serif text-base font-semibold text-[#1F2937]">Recent Borrowing Requests</h3>
                    <Link :href="`${basePrefix}/requests`" class="text-xs font-semibold text-[#40916C] hover:text-[#1B4332]">Review Requests</Link>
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
                            <tr v-for="req in props.recentRequests" :key="req.id">
                                <td class="py-3 pr-4 font-mono text-xs font-semibold text-[#1B4332]">{{ req.id }}</td>
                                <td class="py-3 pr-4 text-xs">{{ req.borrowerName }}</td>
                                <td class="py-3 pr-4 text-xs font-medium">{{ req.bookTitle }}</td>
                                <td class="py-3 pr-4 text-xs text-gray-500">{{ formatDate(req.requestDate) }}</td>
                                <td class="py-3 pr-4"><StatusBadge :status="req.status" /></td>
                                <td class="py-3 text-right space-x-1.5">
                                    <button type="button" @click="detailReq = req" class="rounded-lg border border-stone-200 px-2 py-1 text-xs font-semibold hover:bg-stone-50">View</button>
                                    <button
                                        v-if="req.status === 'Pending'"
                                        type="button"
                                        :disabled="processingAction === `request-${req.id}`"
                                        @click="approveTarget = req; actionError = ''"
                                        class="rounded-lg bg-[#1B4332] px-2 py-1 text-xs font-semibold text-white hover:bg-[#40916C] disabled:opacity-50"
                                    >
                                        Approve
                                    </button>
                                    <button
                                        v-if="req.status === 'Pending'"
                                        type="button"
                                        :disabled="processingAction === `request-${req.id}`"
                                        @click="rejectTarget = req; rejectReason = ''; rejectError = ''"
                                        class="rounded-lg bg-red-600 px-2 py-1 text-xs font-semibold text-white hover:bg-red-700 disabled:opacity-50"
                                    >
                                        Reject
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="props.recentRequests.length === 0">
                                <td colspan="6" class="py-8 text-center text-sm text-gray-500">No borrowing requests yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Active Borrowings & Pending Returns -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <section class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs">
                    <h3 class="font-serif text-base font-semibold text-[#1F2937] mb-4">Upcoming Due Dates</h3>
                    <div class="space-y-2.5">
                        <div v-for="b in props.activeBorrowings" :key="b.id" class="flex items-center justify-between gap-3 rounded-xl border border-stone-100 bg-[#F8F5EE]/60 p-3 text-xs">
                            <div>
                                <p class="font-semibold text-[#1F2937]">{{ b.bookTitle }}</p>
                                <p class="text-gray-500">
                                    {{ b.borrowerName }} &middot; Due {{ formatDate(b.dueDate) }}
                                    <span :class="b.remainingDays < 0 ? 'font-semibold text-red-600' : ''">
                                        ({{ b.remainingDays < 0 ? `${Math.abs(b.remainingDays)}d overdue` : `${b.remainingDays}d left` }})
                                    </span>
                                </p>
                            </div>
                            <StatusBadge :status="b.status" />
                        </div>
                        <p v-if="props.activeBorrowings.length === 0" class="py-6 text-center text-sm text-gray-500">No active borrowings.</p>
                    </div>
                </section>

                <section id="pending-returns" class="scroll-mt-24 rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-serif text-base font-semibold text-[#1F2937]">Pending Return Requests</h3>
                        <Link :href="`${basePrefix}/returns`" class="text-xs font-semibold text-[#40916C]">Inspect Returns</Link>
                    </div>
                    <div class="space-y-2.5">
                        <div
                            v-for="item in props.pendingReturns"
                            :key="item.id"
                            class="flex items-center justify-between gap-3 rounded-xl border border-stone-100 bg-[#F8F5EE]/60 p-3 text-xs"
                        >
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-[#1F2937]">{{ item.bookTitle }}</p>
                                <p class="text-gray-500">{{ item.borrowerName }} &middot; {{ formatDate(item.requestDate) }}</p>
                                <p v-if="item.bookCondition" class="mt-0.5 text-gray-500">Condition: {{ item.bookCondition }}</p>
                            </div>
                            <Link :href="`${basePrefix}/returns`" class="shrink-0 rounded-lg bg-[#1B4332] px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-[#40916C]">
                                Inspect
                            </Link>
                        </div>
                        <p v-if="props.pendingReturns.length === 0" class="py-6 text-center text-sm text-gray-500">No pending return requests.</p>
                    </div>
                </section>
            </div>

            <!-- Recent Activities -->
            <section class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-serif text-base font-semibold text-[#1F2937]">Recent Activities</h3>
                    <Link :href="`${basePrefix}/activity-logs`" class="text-xs font-semibold text-[#40916C]">View Logs</Link>
                </div>
                <div class="space-y-2.5">
                    <div
                        v-for="log in props.recentActivities"
                        :key="log.id"
                        class="flex items-start gap-2.5 rounded-xl border border-stone-100 bg-[#F8F5EE]/60 p-3 text-xs"
                    >
                        <Activity class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#40916C]" />
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-[#1F2937]">{{ log.action }}</p>
                            <p class="text-gray-600">{{ log.description }}</p>
                        </div>
                        <span class="shrink-0 text-[11px] text-gray-400">{{ log.timestamp }}</span>
                    </div>
                    <p v-if="props.recentActivities.length === 0" class="py-6 text-center text-sm text-gray-500">No activity recorded yet.</p>
                </div>
            </section>
        </div>

        <ConfirmModal
            :open="!!detailReq"
            :title="`Request ${detailReq?.id}`"
            :message="`${detailReq?.borrowerName} requested '${detailReq?.bookTitle}' on ${formatDate(detailReq?.requestDate)}. Status: ${detailReq?.status}. ${detailReq?.notes || detailReq?.rejectionReason || ''}`"
            confirm-label="Close"
            @close="detailReq = null"
            @confirm="detailReq = null"
        />

        <ConfirmModal
            :open="!!approveTarget"
            title="Approve borrowing request?"
            :record-name="approveTarget?.id"
            :description="`Approve ${approveTarget?.borrowerName}'s request for '${approveTarget?.bookTitle}'?`"
            confirm-label="Approve Request"
            variant="success"
            :loading="processingAction === `request-${approveTarget?.id}`"
            :error="actionError"
            @close="approveTarget = null"
            @confirm="confirmApprove"
        />

        <div v-if="rejectTarget && !rejectConfirmOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @click.self="rejectTarget = null">
            <form class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl" novalidate @submit.prevent="prepareReject">
                <h3 class="font-serif text-lg font-semibold text-[#1F2937]">Reject Request {{ rejectTarget.id }}</h3>
                <label for="rejection-reason" class="mt-4 block text-sm font-medium text-[#1F2937]">Reason for rejection</label>
                <textarea
                    id="rejection-reason"
                    v-model="rejectReason"
                    required
                    maxlength="2000"
                    rows="4"
                    placeholder="Explain why this request is being rejected..."
                    class="mt-2 w-full rounded-xl border border-stone-200 p-3 text-sm focus:border-[#40916C] focus:outline-none"
                />
                <p v-if="rejectError" class="mt-1 text-xs text-red-600">{{ rejectError }}</p>
                <div class="mt-4 flex justify-end gap-2">
                    <button
                        type="button"
                        @click="rejectTarget = null; rejectReason = ''; rejectError = ''; rejectConfirmOpen = false"
                        class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-semibold"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        :disabled="!rejectReason.trim() || processingAction === `request-${rejectTarget.id}`"
                        class="rounded-xl bg-red-600 px-4 py-2 text-xs font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Reject
                    </button>
                </div>
            </form>
        </div>
        <ConfirmModal
            :open="rejectConfirmOpen"
            title="Reject borrowing request?"
            :record-name="rejectTarget?.id"
            :description="`Reject ${rejectTarget?.borrowerName}'s request for '${rejectTarget?.bookTitle}'? Reason: ${rejectReason}`"
            confirm-label="Reject Request"
            variant="destructive"
            :loading="processingAction === `request-${rejectTarget?.id}`"
            :error="rejectError"
            @close="rejectConfirmOpen = false"
            @confirm="confirmReject"
        />
    </AdminLayout>
</template>
