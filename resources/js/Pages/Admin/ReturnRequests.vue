<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useInertiaPolling } from '@/Composables/useInertiaPolling';
import { Search } from 'lucide-vue-next';

const props = defineProps({
    returnRequests: { type: Array, required: true },
    settings: { type: Object, required: true },
});

const page = usePage();
const search = ref('');
const statusFilter = ref('All');
const dateFilter = ref('');
const detailReturn = ref(null);
const returnTarget = ref(null);
const rejectTarget = ref(null);
const rejectReason = ref('');
const actionError = ref('');
const returnError = ref('');
const rejectError = ref('');
const processing = ref(false);
const returnForm = reactive({
    book_condition: 'Good Condition',
    condition_notes: '',
    damage_fee: '',
    replacement_amount: '',
});

const filteredReturns = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.returnRequests.filter((returnRequest) => {
        const matchesSearch = !query
            || returnRequest.returnId.toLowerCase().includes(query)
            || returnRequest.borrowerName.toLowerCase().includes(query)
            || returnRequest.username.toLowerCase().includes(query)
            || returnRequest.bookTitle.toLowerCase().includes(query);
        const matchesStatus = statusFilter.value === 'All' || returnRequest.status === statusFilter.value;
        const matchesDate = !dateFilter.value || String(returnRequest.requestDate || '').slice(0, 10) === dateFilter.value;

        return matchesSearch && matchesStatus && matchesDate;
    });
});

const formatPeso = (amount) => `₱${Number(amount || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

const openReturn = (item) => {
    returnTarget.value = item;
    returnError.value = '';
    Object.assign(returnForm, {
        book_condition: 'Good Condition',
        condition_notes: '',
        damage_fee: '',
        replacement_amount: item.replacementCost > 0 ? item.replacementCost : '',
    });
};

const closeReturn = () => {
    if (processing.value) return;
    returnTarget.value = null;
    returnError.value = '';
};

const confirmReturn = () => {
    if (!returnTarget.value) return;

    returnError.value = '';
    processing.value = true;
    router.post(`/admin_dashboard/returns/${returnTarget.value.id}/confirm`, {
        ...returnForm,
        damage_fee: returnForm.book_condition === 'Damaged' ? Number(returnForm.damage_fee) : 0,
        replacement_amount: returnForm.book_condition === 'Destroyed'
            ? Number(returnForm.replacement_amount || returnTarget.value.replacementCost)
            : null,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            returnTarget.value = null;
        },
        onError: (errors) => {
            returnError.value = Object.values(errors)[0] || 'Unable to confirm this return.';
        },
        onFinish: () => {
            processing.value = false;
        },
    });
};

const confirmReject = () => {
    if (!rejectTarget.value) return;
    if (!rejectReason.value.trim()) {
        rejectError.value = 'Enter a rejection reason.';
        return;
    }

    actionError.value = '';
    processing.value = true;
    router.post(`/admin_dashboard/returns/${rejectTarget.value.id}/reject`, { reason: rejectReason.value.trim() }, {
        preserveScroll: true,
        onSuccess: () => {
            rejectTarget.value = null;
            rejectReason.value = '';
        },
        onError: (errors) => {
            rejectError.value = Object.values(errors)[0] || 'Unable to reject this return request.';
        },
        onFinish: () => {
            processing.value = false;
        },
    });
};

useInertiaPolling(['returnRequests', 'settings'], {
    enabled: () => !processing.value,
});
</script>

<template>
    <Head title="Return Requests" />

    <AdminLayout title="Return Requests">
        <div class="space-y-5">
            <div v-if="page.props.flash?.status" role="status" class="rounded-xl border border-[#40916C]/30 bg-white px-4 py-3 text-sm font-medium text-[#1B4332]">
                {{ page.props.flash.status }}
            </div>
            <div v-if="actionError || page.props.errors?.returnRequest" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ actionError || page.props.errors?.returnRequest }}
            </div>

            <div class="flex flex-col gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs lg:flex-row">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input v-model="search" type="search" placeholder="Search return ID, borrower, username, book..." class="w-full rounded-xl border border-stone-200 py-2 pl-9 pr-3 text-sm" />
                </div>
                <select v-model="statusFilter" aria-label="Filter by return status" class="rounded-xl border border-stone-200 px-3 py-2 text-sm">
                    <option value="All">All Statuses</option>
                    <option value="Pending">Pending</option>
                    <option value="Confirmed">Confirmed</option>
                    <option value="Rejected">Rejected</option>
                </select>
                <label class="flex items-center gap-2 rounded-xl border border-stone-200 px-3 py-2 text-xs text-gray-500">
                    Request date
                    <input v-model="dateFilter" type="date" class="text-sm text-[#1F2937] outline-none" />
                </label>
            </div>

            <EmptyState v-if="filteredReturns.length === 0" title="No return requests found" />

            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full min-w-[980px] text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Return ID</th>
                            <th class="px-4 py-3">Borrower</th>
                            <th class="px-4 py-3">Book Title</th>
                            <th class="px-4 py-3">Request Date</th>
                            <th class="px-4 py-3">Overdue Days</th>
                            <th class="px-4 py-3">Estimated Overdue Fine</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="item in filteredReturns" :key="item.id" class="hover:bg-[#F8F5EE]/40">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-[#1B4332]">{{ item.returnId }}</td>
                            <td class="px-4 py-3">
                                <p class="text-xs font-medium">{{ item.borrowerName }}</p>
                                <p class="text-[11px] text-gray-500">@{{ item.username }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs font-medium">{{ item.bookTitle }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ item.requestDate }}</td>
                            <td class="px-4 py-3 text-xs" :class="item.overdueDays > 0 ? 'font-semibold text-red-700' : 'text-gray-600'">{{ item.overdueDays }}</td>
                            <td class="px-4 py-3 text-xs font-semibold">{{ formatPeso(item.estimatedFine) }}</td>
                            <td class="px-4 py-3"><StatusBadge :status="item.status" /></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" @click="detailReturn = item" class="rounded-lg border border-stone-200 px-2.5 py-1.5 text-xs font-semibold hover:bg-stone-50">View</button>
                                    <button
                                        v-if="item.status === 'Pending'"
                                        type="button"
                                        :disabled="processing"
                                        @click="openReturn(item)"
                                        class="rounded-lg bg-[#1B4332] px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-[#40916C] disabled:opacity-50"
                                    >
                                        Confirm Return
                                    </button>
                                    <button
                                        v-if="item.status === 'Pending'"
                                        type="button"
                                        :disabled="processing"
                                        @click="rejectTarget = item; rejectReason = ''; rejectError = ''"
                                        class="rounded-lg bg-red-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-red-700 disabled:opacity-50"
                                    >
                                        Reject
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <ConfirmModal
            :open="!!detailReturn"
            :title="`Return ${detailReturn?.returnId || ''}`"
            :message="`${detailReturn?.borrowerName} returned '${detailReturn?.bookTitle}' for inspection. Request status: ${detailReturn?.status}. ${detailReturn?.conditionNotes || ''}`"
            confirm-label="Close"
            @close="detailReturn = null"
            @confirm="detailReturn = null"
        />

        <div v-if="returnTarget" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4 backdrop-blur-[1px]">
            <form class="my-auto w-full max-w-lg space-y-4 rounded-2xl bg-white p-5 shadow-xl sm:p-6" @submit.prevent="confirmReturn">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#40916C]">Inspect Book</p>
                    <h2 class="mt-1 font-serif text-lg font-semibold text-[#1B4332]">Confirm Return · {{ returnTarget.returnId }}</h2>
                    <p class="mt-1 text-sm text-gray-600">{{ returnTarget.borrowerName }} · {{ returnTarget.bookTitle }}</p>
                </div>

                <p v-if="returnError" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ returnError }}</p>

                <div>
                    <label for="book-condition" class="mb-1 block text-xs font-medium text-gray-700">Book Condition *</label>
                    <select id="book-condition" v-model="returnForm.book_condition" required class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm">
                        <option>Good Condition</option>
                        <option>Damaged</option>
                        <option>Destroyed</option>
                    </select>
                </div>

                <div v-if="returnForm.book_condition !== 'Good Condition'">
                    <label for="condition-notes" class="mb-1 block text-xs font-medium text-gray-700">Condition Notes / Reason *</label>
                    <textarea id="condition-notes" v-model="returnForm.condition_notes" required maxlength="255" rows="3" placeholder="Describe the damage or destruction..." class="w-full rounded-xl border border-stone-200 p-3 text-sm focus:border-[#40916C] focus:outline-none" />
                </div>

                <div v-if="returnForm.book_condition === 'Damaged'">
                    <label for="damage-fee" class="mb-1 block text-xs font-medium text-gray-700">Repair / Damage Fee (PHP) *</label>
                    <input id="damage-fee" v-model.number="returnForm.damage_fee" type="number" min="0.01" max="99999999.99" step="0.01" required class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm" />
                    <p class="mt-1 text-[11px] text-gray-500">The damaged copy will not be returned to available inventory.</p>
                </div>

                <div v-if="returnForm.book_condition === 'Destroyed'">
                    <label for="replacement-amount" class="mb-1 block text-xs font-medium text-gray-700">Replacement Fine (PHP) *</label>
                    <input
                        id="replacement-amount"
                        v-model.number="returnForm.replacement_amount"
                        type="number"
                        min="0.01"
                        max="99999999.99"
                        step="0.01"
                        required
                        class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm"
                    />
                    <p class="mt-1 text-[11px] text-gray-500">
                        {{ returnTarget.replacementCost > 0 ? `Suggested replacement cost: ${formatPeso(returnTarget.replacementCost)}.` : 'No replacement cost is configured; enter and confirm a valid amount.' }}
                        The destroyed copy will be removed from current inventory.
                    </p>
                </div>

                <div class="rounded-xl bg-[#F8F5EE] px-3 py-2 text-xs text-gray-600">
                    Overdue fine is assessed separately at {{ formatPeso(props.settings.overdueRate) }} per overdue day:
                    {{ returnTarget.overdueDays }} day(s), estimated {{ formatPeso(returnTarget.estimatedFine) }}.
                </div>

                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" :disabled="processing" @click="closeReturn" class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-semibold disabled:opacity-50">Cancel</button>
                    <button type="submit" :disabled="processing" class="rounded-xl bg-[#1B4332] px-4 py-2 text-xs font-semibold text-white hover:bg-[#40916C] disabled:opacity-50">
                        {{ processing ? 'Processing...' : 'Confirm Return' }}
                    </button>
                </div>
            </form>
        </div>

        <div v-if="rejectTarget" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <form class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl" @submit.prevent="confirmReject">
                <h3 class="font-serif text-lg font-semibold text-[#1B4332]">Reject Return Request</h3>
                <p class="mt-1 text-xs text-gray-600">{{ rejectTarget.returnId }} · {{ rejectTarget.bookTitle }}</p>
                <label for="return-rejection-reason" class="mt-4 block text-xs font-medium text-gray-700">Reason *</label>
                <textarea id="return-rejection-reason" v-model="rejectReason" required maxlength="1000" rows="3" placeholder="Explain why this return request is rejected..." class="mt-1 w-full rounded-xl border border-stone-200 p-3 text-sm" />
                <p v-if="rejectError" role="alert" class="mt-1 text-xs text-red-600">{{ rejectError }}</p>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" :disabled="processing" @click="rejectTarget = null" class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-semibold">Cancel</button>
                    <button type="submit" :disabled="processing" class="rounded-xl bg-red-600 px-4 py-2 text-xs font-semibold text-white disabled:opacity-50">Reject Request</button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
