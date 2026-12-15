<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import SummaryCard from '@/Components/Borrower/SummaryCard.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import {
    AlertTriangle,
    BookOpen,
    CalendarDays,
    Eye,
    Pencil,
    Search,
    UserCheck,
    Users,
    UserX,
    WalletCards,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    borrowers: { type: Array, required: true },
    summary: { type: Object, required: true },
    borrowerHistory: { type: Array, default: () => [] },
    borrowerFines: { type: Array, default: () => [] },
});

const page = usePage();
const search = ref('');
const statusFilter = ref('All');
const viewBorrower = ref(null);
const editBorrower = ref(null);
const editConfirmOpen = ref(false);
const statusConfirmTarget = ref(null);
const detailsLoading = ref(false);
const detailsError = ref('');
const editError = ref('');
const actionError = ref('');
const editProcessing = ref(false);
const statusProcessingId = ref(null);
const editForm = reactive({ name: '', username: '', phone: '' });
const currencyFormatter = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' });

const filteredBorrowers = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.borrowers.filter((borrower) => {
        const matchesSearch = !query
            || (borrower.borrowerId || '').toLowerCase().includes(query)
            || borrower.name.toLowerCase().includes(query)
            || (borrower.email || '').toLowerCase().includes(query)
            || borrower.username.toLowerCase().includes(query);
        const matchesStatus = statusFilter.value === 'All' || borrower.status === statusFilter.value;

        return matchesSearch && matchesStatus;
    });
});

const selectedBorrower = computed(() => {
    if (!viewBorrower.value) return null;

    return props.borrowers.find((borrower) => borrower.userId === viewBorrower.value.userId)
        || viewBorrower.value;
});

const outstandingFineTotal = computed(() =>
    props.borrowerFines
        .filter((fine) => fine.status === 'Unpaid')
        .reduce((total, fine) => total + Number(fine.amount), 0)
);

const formatPeso = (amount) => currencyFormatter.format(Number(amount) || 0);

const formatDate = (value) => {
    if (!value) return '—';

    const [year, month, day] = String(value).slice(0, 10).split('-').map(Number);
    if (!year || !month || !day) return String(value);

    return new Date(year, month - 1, day).toLocaleDateString('en', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
};

const firstError = (errors, fallback) => Object.values(errors)[0] || fallback;

const openDetails = (borrower) => {
    viewBorrower.value = borrower;
    detailsLoading.value = true;
    detailsError.value = '';

    router.reload({
        only: ['borrowerHistory', 'borrowerFines'],
        data: { details: borrower.userId },
        preserveState: true,
        preserveScroll: true,
        onError: (errors) => {
            detailsError.value = firstError(errors, 'Unable to load borrower details.');
        },
        onFinish: () => {
            detailsLoading.value = false;
        },
    });
};

const openEdit = (borrower) => {
    editBorrower.value = borrower;
    editError.value = '';
    Object.assign(editForm, {
        name: borrower.name,
        username: borrower.username,
        phone: borrower.contactNumber || '',
    });
};

const closeEdit = () => {
    if (editProcessing.value) return;
    editBorrower.value = null;
    editError.value = '';
};

const saveEdit = () => {
    if (!editBorrower.value) return;

    editError.value = '';
    editConfirmOpen.value = true;
};

const confirmSaveEdit = () => {
    if (!editBorrower.value || editProcessing.value) return;

    editProcessing.value = true;
    router.put(`/admin_dashboard/borrowers/${editBorrower.value.userId}`, {
        name: editForm.name,
        username: editForm.username,
        phone: editForm.phone.trim() || null,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            editConfirmOpen.value = false;
            editBorrower.value = null;
        },
        onError: (errors) => {
            editError.value = firstError(errors, 'Unable to save borrower details.');
        },
        onFinish: () => {
            editProcessing.value = false;
        },
    });
};

const changeStatus = (borrower) => {
    if (statusProcessingId.value !== null) return;

    actionError.value = '';
    statusConfirmTarget.value = borrower;
};

const confirmChangeStatus = () => {
    if (!statusConfirmTarget.value || statusProcessingId.value !== null) return;

    const borrower = statusConfirmTarget.value;
    statusProcessingId.value = borrower.userId;
    router.patch(`/admin_dashboard/borrowers/${borrower.userId}/status`, {
        status: borrower.status === 'Active' ? 'Inactive' : 'Active',
    }, {
        preserveScroll: true,
        onSuccess: () => {
            statusConfirmTarget.value = null;
        },
        onError: (errors) => {
            actionError.value = firstError(errors, 'Unable to update borrower status.');
        },
        onFinish: () => {
            statusProcessingId.value = null;
        },
    });
};

let pollingTimer = null;
let refreshInProgress = false;

const refreshVisibleData = () => {
    if (
        document.visibilityState !== 'visible'
        || refreshInProgress
        || detailsLoading.value
        || editProcessing.value
        || statusProcessingId.value !== null
    ) return;

    refreshInProgress = true;
    const only = ['summary', 'borrowers'];
    const data = {};

    if (viewBorrower.value) {
        only.push('borrowerHistory', 'borrowerFines');
        data.details = viewBorrower.value.userId;
    }

    router.reload({
        only,
        data,
        preserveState: true,
        preserveScroll: true,
        onFinish: () => {
            refreshInProgress = false;
        },
    });
};

const handleVisibilityChange = () => {
    if (document.visibilityState === 'visible') {
        refreshVisibleData();
    }
};

onMounted(() => {
    pollingTimer = window.setInterval(refreshVisibleData, 5000);
    document.addEventListener('visibilitychange', handleVisibilityChange);
});

onBeforeUnmount(() => {
    if (pollingTimer !== null) {
        window.clearInterval(pollingTimer);
    }

    document.removeEventListener('visibilitychange', handleVisibilityChange);
});
</script>

<template>
    <Head title="Borrower Management" />

    <AdminLayout title="Borrowers">
        <div class="space-y-6">
            <div
                v-if="page.props.flash?.status"
                role="status"
                class="rounded-xl border border-[#40916C]/30 bg-white px-4 py-3 text-sm font-medium text-[#1B4332]"
            >
                {{ page.props.flash.status }}
            </div>
            <div
                v-if="actionError || page.props.errors?.borrower"
                role="alert"
                class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
            >
                {{ actionError || page.props.errors?.borrower }}
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <SummaryCard label="Total Borrowers" :value="props.summary.total">
                    <template #icon><Users class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard label="Active Borrowers" :value="props.summary.active">
                    <template #icon><UserCheck class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard label="Inactive Borrowers" :value="props.summary.inactive">
                    <template #icon><UserX class="h-4 w-4" /></template>
                </SummaryCard>
                <SummaryCard
                    label="With Overdue Books"
                    :value="props.summary.overdue"
                    :tone="props.summary.overdue > 0 ? 'danger' : 'default'"
                >
                    <template #icon><AlertTriangle class="h-4 w-4" /></template>
                </SummaryCard>
            </div>

            <div class="flex flex-col gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs sm:flex-row">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Search borrower ID, name, username..."
                        class="w-full rounded-xl border border-stone-200 py-2 pl-9 pr-3 text-sm focus:border-[#40916C] focus:outline-none"
                    />
                </div>
                <select
                    v-model="statusFilter"
                    aria-label="Filter borrowers by status"
                    class="rounded-xl border border-stone-200 px-3 py-2 text-sm"
                >
                    <option value="All">All Statuses</option>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                </select>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full min-w-[1180px] text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Borrower ID</th>
                            <th class="px-4 py-3">Full Name / Username</th>
                            <th class="px-4 py-3">Email</th>
                            <th class="px-4 py-3">Contact</th>
                            <th class="px-4 py-3">Registered</th>
                            <th class="px-4 py-3">Active</th>
                            <th class="px-4 py-3">Overdue</th>
                            <th class="px-4 py-3">Outstanding Fines</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="borrower in filteredBorrowers" :key="borrower.userId" class="transition hover:bg-[#F8F5EE]/40">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-[#1B4332]">{{ borrower.borrowerId || '—' }}</td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-[#1F2937]">{{ borrower.name }}</p>
                                <p class="text-xs text-gray-500">@{{ borrower.username }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600">
                                <span class="block max-w-[220px] truncate" :title="borrower.email || ''">
                                    {{ borrower.email || '—' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600">{{ borrower.contactNumber || '—' }}</td>
                            <td class="px-4 py-3 text-xs text-gray-600">{{ formatDate(borrower.registrationDate) }}</td>
                            <td class="px-4 py-3 text-xs font-semibold">{{ borrower.activeBorrowings }}</td>
                            <td class="px-4 py-3 text-xs font-semibold" :class="borrower.overdueBooks > 0 ? 'text-red-700' : 'text-gray-600'">
                                {{ borrower.overdueBooks }}
                            </td>
                            <td class="px-4 py-3 text-xs font-semibold">{{ formatPeso(borrower.outstandingFines) }}</td>
                            <td class="px-4 py-3"><StatusBadge :status="borrower.status" /></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <button
                                        type="button"
                                        :aria-label="`View ${borrower.name}`"
                                        :title="`View ${borrower.name}`"
                                        @click="openDetails(borrower)"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-stone-200 text-gray-600 transition hover:border-[#40916C] hover:bg-[#F8F5EE] hover:text-[#1B4332]"
                                    >
                                        <Eye class="h-4 w-4" />
                                    </button>
                                    <button
                                        type="button"
                                        :aria-label="`Edit ${borrower.name}`"
                                        :title="`Edit ${borrower.name}`"
                                        @click="openEdit(borrower)"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-stone-200 text-[#1B4332] transition hover:border-[#40916C] hover:bg-[#F8F5EE]"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </button>
                                    <button
                                        type="button"
                                        :aria-label="`${borrower.status === 'Active' ? 'Deactivate' : 'Activate'} ${borrower.name}`"
                                        :title="`${borrower.status === 'Active' ? 'Deactivate' : 'Activate'} ${borrower.name}`"
                                        :disabled="statusProcessingId !== null"
                                        @click="changeStatus(borrower)"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-stone-200 text-[#1B4332] transition hover:bg-[#F8F5EE] disabled:cursor-wait disabled:opacity-50"
                                    >
                                        <UserX v-if="borrower.status === 'Active'" class="h-4 w-4" />
                                        <UserCheck v-else class="h-4 w-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="filteredBorrowers.length === 0">
                            <td colspan="10" class="px-4 py-10">
                                <EmptyState title="No borrowers found" />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p class="text-right text-xs text-gray-500">Database syncs every 5 seconds while this page is visible.</p>
        </div>

        <div
            v-if="selectedBorrower"
            class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4 backdrop-blur-[2px]"
            @click.self="viewBorrower = null"
        >
            <section role="dialog" aria-modal="true" aria-labelledby="borrower-details-title" class="my-auto max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
                <header class="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-stone-100 bg-white px-5 py-4 sm:px-7">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-[#40916C]">Borrower Account</p>
                        <h2 id="borrower-details-title" class="mt-1 truncate font-serif text-xl font-semibold text-[#1B4332] sm:text-2xl">
                            {{ selectedBorrower.name }}
                        </h2>
                        <p class="mt-1 text-sm text-gray-600">{{ selectedBorrower.borrowerId || 'No borrower ID' }} · @{{ selectedBorrower.username }}</p>
                    </div>
                    <button type="button" aria-label="Close borrower details" @click="viewBorrower = null" class="rounded-lg p-2 text-gray-400 transition hover:bg-stone-100 hover:text-gray-700">
                        <X class="h-5 w-5" />
                    </button>
                </header>

                <div class="space-y-6 p-5 sm:p-7">
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div class="rounded-xl border border-stone-100 bg-[#F8F5EE]/60 p-3">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Account Status</p>
                            <div class="mt-2"><StatusBadge :status="selectedBorrower.status" /></div>
                        </div>
                        <div class="rounded-xl border border-stone-100 bg-[#F8F5EE]/60 p-3">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Active Borrowings</p>
                            <p class="mt-2 text-lg font-semibold text-[#1B4332]">{{ selectedBorrower.activeBorrowings }}</p>
                        </div>
                        <div class="rounded-xl border border-stone-100 bg-[#F8F5EE]/60 p-3">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Overdue Books</p>
                            <p class="mt-2 text-lg font-semibold" :class="selectedBorrower.overdueBooks > 0 ? 'text-red-700' : 'text-[#1B4332]'">
                                {{ selectedBorrower.overdueBooks }}
                            </p>
                        </div>
                        <div class="rounded-xl border border-stone-100 bg-[#F8F5EE]/60 p-3">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Outstanding Fines</p>
                            <p class="mt-2 text-lg font-semibold text-[#1B4332]">{{ formatPeso(selectedBorrower.outstandingFines) }}</p>
                        </div>
                    </div>

                    <div v-if="detailsError" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        {{ detailsError }}
                    </div>
                    <div v-else-if="detailsLoading" class="rounded-xl border border-stone-100 p-8 text-center text-sm text-gray-500">
                        Loading borrower history and fines...
                    </div>
                    <template v-else>
                        <section>
                            <div class="mb-3 flex items-center gap-2">
                                <BookOpen class="h-4 w-4 text-[#40916C]" />
                                <h3 class="font-serif text-base font-semibold text-[#1B4332]">Borrowing History</h3>
                            </div>
                            <div v-if="props.borrowerHistory.length" class="overflow-x-auto rounded-xl border border-stone-200">
                                <table class="w-full min-w-[600px] text-left text-sm">
                                    <thead class="bg-[#F8F5EE] text-xs font-semibold uppercase text-gray-500">
                                        <tr>
                                            <th class="px-3 py-2.5">Book</th>
                                            <th class="px-3 py-2.5">Borrowed</th>
                                            <th class="px-3 py-2.5">Due</th>
                                            <th class="px-3 py-2.5">Returned</th>
                                            <th class="px-3 py-2.5">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-stone-100">
                                        <tr v-for="record in props.borrowerHistory" :key="record.id">
                                            <td class="px-3 py-2.5 font-medium text-[#1F2937]">{{ record.bookTitle }}</td>
                                            <td class="px-3 py-2.5 text-xs text-gray-600">{{ formatDate(record.borrowedDate) }}</td>
                                            <td class="px-3 py-2.5 text-xs text-gray-600">{{ formatDate(record.dueDate) }}</td>
                                            <td class="px-3 py-2.5 text-xs text-gray-600">{{ formatDate(record.returnedDate) }}</td>
                                            <td class="px-3 py-2.5"><StatusBadge :status="record.status" /></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <p v-else class="rounded-xl border border-dashed border-stone-200 px-4 py-6 text-center text-sm text-gray-500">No borrowing history.</p>
                        </section>

                        <section>
                            <div class="mb-3 flex items-center gap-2">
                                <WalletCards class="h-4 w-4 text-[#40916C]" />
                                <h3 class="font-serif text-base font-semibold text-[#1B4332]">Fines</h3>
                                <span class="ml-auto text-xs font-semibold text-[#1B4332]">Outstanding: {{ formatPeso(outstandingFineTotal) }}</span>
                            </div>
                            <div v-if="props.borrowerFines.length" class="space-y-2">
                                <article v-for="fine in props.borrowerFines" :key="fine.id" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-stone-100 p-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-[#1F2937]">{{ fine.bookTitle }}</p>
                                        <p class="mt-1 text-xs text-gray-500">{{ fine.reason }} · {{ formatDate(fine.createdAt) }}</p>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <span class="text-sm font-semibold text-[#1B4332]">{{ formatPeso(fine.amount) }}</span>
                                        <StatusBadge :status="fine.status || 'Unpaid'" />
                                    </div>
                                </article>
                            </div>
                            <p v-else class="rounded-xl border border-dashed border-stone-200 px-4 py-6 text-center text-sm text-gray-500">No fine records.</p>
                        </section>

                        <p class="flex items-center gap-1.5 text-xs text-gray-500">
                            <CalendarDays class="h-3.5 w-3.5" />
                            Registered {{ formatDate(selectedBorrower.registrationDate) }} · Contact {{ selectedBorrower.contactNumber || 'not provided' }}
                        </p>
                    </template>
                </div>

                <footer class="flex justify-end border-t border-stone-100 px-5 py-4 sm:px-7">
                    <button type="button" @click="viewBorrower = null" class="rounded-xl bg-[#1B4332] px-4 py-2 text-sm font-semibold text-white hover:bg-[#40916C]">
                        Close
                    </button>
                </footer>
            </section>
        </div>

        <div v-if="editBorrower" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/40 p-4" @click.self="closeEdit">
            <form class="my-auto w-full max-w-md space-y-4 rounded-2xl bg-white p-5 shadow-xl sm:p-6" @submit.prevent="saveEdit">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-[#40916C]">Borrower Account</p>
                        <h3 class="mt-1 font-serif text-lg font-semibold text-[#1B4332]">Edit Details</h3>
                    </div>
                    <button type="button" aria-label="Close edit form" :disabled="editProcessing" @click="closeEdit" class="rounded-lg p-2 text-gray-400 hover:bg-stone-100 disabled:opacity-50">
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <p v-if="editError" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ editError }}</p>

                <div>
                    <label for="borrower-name" class="mb-1 block text-xs font-medium text-gray-700">Full Name</label>
                    <input id="borrower-name" v-model="editForm.name" required maxlength="255" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm focus:border-[#40916C] focus:outline-none" />
                </div>
                <div>
                    <label for="borrower-username" class="mb-1 block text-xs font-medium text-gray-700">Username</label>
                    <input id="borrower-username" v-model="editForm.username" required maxlength="50" autocomplete="off" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm focus:border-[#40916C] focus:outline-none" />
                </div>
                <div>
                    <label for="borrower-phone" class="mb-1 block text-xs font-medium text-gray-700">Contact Number</label>
                    <input id="borrower-phone" v-model="editForm.phone" maxlength="20" type="tel" inputmode="tel" pattern="(?=(?:.*[0-9]){7,})\+?[0-9][0-9\s().-]{5,18}[0-9]" title="Enter a valid phone number with at least 7 digits." class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm focus:border-[#40916C] focus:outline-none" />
                </div>

                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" :disabled="editProcessing" @click="closeEdit" class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-semibold disabled:opacity-50">Cancel</button>
                    <button type="submit" :disabled="editProcessing" class="rounded-xl bg-[#1B4332] px-4 py-2 text-xs font-semibold text-white hover:bg-[#40916C] disabled:opacity-50">
                        {{ editProcessing ? 'Saving...' : 'Save Changes' }}
                    </button>
                </div>
            </form>
        </div>
        <ConfirmModal
            :open="editConfirmOpen"
            title="Save borrower changes?"
            :record-name="editBorrower?.name"
            :description="`Save the updated name, username, and contact number for ${editBorrower?.name}?`"
            confirm-label="Save Changes"
            variant="warning"
            :loading="editProcessing"
            :error="editError"
            @close="editConfirmOpen = false"
            @confirm="confirmSaveEdit"
        />
        <ConfirmModal
            :open="!!statusConfirmTarget"
            :title="statusConfirmTarget?.status === 'Active' ? 'Deactivate account?' : 'Activate account?'"
            :record-name="statusConfirmTarget?.name"
            :description="statusConfirmTarget?.status === 'Active'
                ? 'This borrower will not be able to sign in or submit borrowing requests until reactivated.'
                : 'This borrower will be able to sign in and use Libra Desk again.'"
            :confirm-label="statusConfirmTarget?.status === 'Active' ? 'Deactivate Account' : 'Activate Account'"
            :variant="statusConfirmTarget?.status === 'Active' ? 'destructive' : 'success'"
            :loading="statusProcessingId !== null"
            :error="actionError"
            @close="statusConfirmTarget = null"
            @confirm="confirmChangeStatus"
        />
    </AdminLayout>
</template>
