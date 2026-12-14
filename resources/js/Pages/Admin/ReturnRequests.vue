<script setup>
import { computed, reactive, ref, watch } from 'vue';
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
const returnConfirmOpen = ref(false);
const rejectTarget = ref(null);
const rejectConfirmOpen = ref(false);
const rejectReason = ref('');
const actionError = ref('');
const returnError = ref('');
const returnErrors = ref({});
const rejectError = ref('');
const processing = ref(false);
const returnForm = reactive({
    book_condition: 'Good Condition',
    condition_notes: '',
    overdue_fine_amount: '0.00',
    condition_fine_amount: '0.00',
    fine_override_reason: '',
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
const roundMoney = (amount) => Math.round((Number(amount || 0) + Number.EPSILON) * 100) / 100;
const suggestedOverdueFine = (item) =>
    roundMoney(Number(item?.overdueDays || 0) * Number(props.settings.overdueRate || 0));
const conditionFine = (condition, item) => {
    const policy = props.settings.fineSettings;
    if (condition === 'Damaged') return roundMoney(policy.damaged_book_fine);
    if (condition === 'Destroyed') {
        return roundMoney(policy.use_replacement_cost_for_destroyed ? item?.replacementCost : policy.destroyed_book_fine);
    }
    if (condition === 'Lost') {
        return roundMoney(policy.use_replacement_cost_for_lost ? item?.replacementCost : policy.lost_book_fine);
    }
    return 0;
};
const moneyCents = (amount) => Math.round(roundMoney(amount) * 100);
const returnFineTotal = computed(() => roundMoney(
    Number(returnForm.overdue_fine_amount || 0)
    + (returnForm.book_condition === 'Good Condition' ? 0 : Number(returnForm.condition_fine_amount || 0))
));
const hasFineOverride = computed(() =>
    moneyCents(returnForm.overdue_fine_amount) !== moneyCents(suggestedOverdueFine(returnTarget.value))
    || (returnForm.book_condition !== 'Good Condition'
        && moneyCents(returnForm.condition_fine_amount) !== moneyCents(conditionFine(returnForm.book_condition, returnTarget.value)))
);
const returnConfirmationDescription = computed(() => {
    const lines = [
        `Condition: ${returnForm.book_condition}`,
        `Overdue fine: ${formatPeso(returnForm.overdue_fine_amount)} (${returnTarget.value?.overdueDays || 0} overdue day(s))`,
    ];

    if (returnForm.book_condition !== 'Good Condition') {
        lines.push(`${returnForm.book_condition} book fine: ${formatPeso(returnForm.condition_fine_amount)}`);
    }

    lines.push(`Total fine: ${formatPeso(returnFineTotal.value)}`);
    if (returnForm.condition_notes.trim()) lines.push(`Condition notes: ${returnForm.condition_notes.trim()}`);
    if (hasFineOverride.value) lines.push(`Adjustment reason: ${returnForm.fine_override_reason.trim()}`);

    return lines.join(' · ');
});

watch(() => returnForm.book_condition, (condition) => {
    returnForm.condition_fine_amount = conditionFine(condition, returnTarget.value).toFixed(2);
    delete returnErrors.value.condition_fine_amount;
});

const clearReturnFieldError = (field) => {
    delete returnErrors.value[field];
};

const openReturn = (item) => {
    returnTarget.value = item;
    returnError.value = '';
    returnErrors.value = {};
    Object.assign(returnForm, {
        book_condition: 'Good Condition',
        condition_notes: '',
        overdue_fine_amount: suggestedOverdueFine(item).toFixed(2),
        condition_fine_amount: '0.00',
        fine_override_reason: '',
    });
};

const closeReturn = () => {
    if (processing.value) return;
    returnTarget.value = null;
    returnError.value = '';
};

const prepareConfirmReturn = () => {
    if (!returnTarget.value || processing.value) return;
    returnError.value = '';
    returnErrors.value = {};

    if (returnForm.book_condition !== 'Good Condition' && !returnForm.condition_notes.trim()) {
        returnErrors.value.condition_notes = 'Enter notes describing the book condition.';
        return;
    }

    const isValidMoney = (value) => {
        const text = String(value ?? '').trim();
        const amount = Number(text);

        return /^\d+(?:\.\d{1,2})?$/.test(text)
            && Number.isFinite(amount)
            && amount >= 0
            && amount <= 99999999.99;
    };

    if (!isValidMoney(returnForm.overdue_fine_amount)) {
        returnErrors.value.overdue_fine_amount = 'Enter a non-negative amount with no more than two decimal places.';
        return;
    }

    if (returnForm.book_condition !== 'Good Condition' && !isValidMoney(returnForm.condition_fine_amount)) {
        returnErrors.value.condition_fine_amount = 'Enter a non-negative amount with no more than two decimal places.';
        return;
    }

    if (hasFineOverride.value && !returnForm.fine_override_reason.trim()) {
        returnErrors.value.fine_override_reason = 'Explain why the calculated policy fine is being adjusted.';
        return;
    }

    returnConfirmOpen.value = true;
};

const confirmReturn = () => {
    if (!returnTarget.value || processing.value) return;

    returnError.value = '';
    returnErrors.value = {};
    processing.value = true;
    router.post(`/admin_dashboard/returns/${returnTarget.value.id}/confirm`, {
        ...returnForm,
        overdue_fine_amount: Number(returnForm.overdue_fine_amount).toFixed(2),
        condition_fine_amount: Number(returnForm.condition_fine_amount).toFixed(2),
        fine_override_reason: returnForm.fine_override_reason.trim(),
    }, {
        preserveScroll: true,
        onSuccess: () => {
            returnConfirmOpen.value = false;
            returnTarget.value = null;
        },
        onError: (errors) => {
            returnErrors.value = errors;
            returnError.value = Object.values(errors)[0] || 'Unable to confirm this return.';
            returnConfirmOpen.value = false;
        },
        onFinish: () => {
            processing.value = false;
        },
    });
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
    if (!rejectTarget.value || processing.value) return;
    actionError.value = '';
    processing.value = true;
    router.post(`/admin_dashboard/returns/${rejectTarget.value.id}/reject`, { reason: rejectReason.value.trim() }, {
        preserveScroll: true,
        onSuccess: () => {
            rejectConfirmOpen.value = false;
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
            <form class="my-auto w-full max-w-2xl space-y-4 rounded-2xl bg-white p-5 shadow-xl sm:p-6" novalidate @submit.prevent="prepareConfirmReturn">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#40916C]">Inspect Book</p>
                    <h2 class="mt-1 font-serif text-lg font-semibold text-[#1B4332]">Confirm Return · {{ returnTarget.returnId }}</h2>
                    <p class="mt-1 text-sm text-gray-600">{{ returnTarget.borrowerName }} · {{ returnTarget.bookTitle }}</p>
                    <p class="mt-0.5 text-xs text-gray-500">ISBN: {{ returnTarget.isbn || '—' }} · {{ returnTarget.overdueDays }} overdue day(s)</p>
                </div>

                <p v-if="returnError" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ returnError }}</p>

                <div>
                    <label for="book-condition" class="mb-1 block text-xs font-medium text-gray-700">Book Condition *</label>
                    <select id="book-condition" v-model="returnForm.book_condition" required class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm">
                        <option>Good Condition</option>
                        <option>Damaged</option>
                        <option>Destroyed</option>
                        <option>Lost</option>
                    </select>
                </div>

                <div v-if="returnForm.book_condition !== 'Good Condition'">
                    <label for="condition-notes" class="mb-1 block text-xs font-medium text-gray-700">Condition Notes / Reason *</label>
                    <textarea id="condition-notes" v-model="returnForm.condition_notes" required maxlength="255" rows="3" placeholder="Describe the damage, destruction, or loss..." :class="['w-full rounded-xl border p-3 text-sm focus:border-[#40916C] focus:outline-none', returnErrors.condition_notes ? 'border-red-400' : 'border-stone-200']" @input="clearReturnFieldError('condition_notes')" />
                    <p v-if="returnErrors.condition_notes" role="alert" class="mt-1 text-xs text-red-600">{{ returnErrors.condition_notes }}</p>
                    <p class="mt-1 text-[11px] text-gray-500">
                        Policy fine: {{ formatPeso(conditionFine(returnForm.book_condition, returnTarget)) }}.
                        <span v-if="returnForm.book_condition === 'Destroyed' || returnForm.book_condition === 'Lost'">The copy will be removed from inventory.</span>
                        <span v-else>The damaged copy will not be returned to available inventory.</span>
                    </p>
                </div>

                <section class="space-y-3 rounded-xl border border-stone-200 bg-[#F8F5EE]/70 p-3 sm:p-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-semibold text-[#1B4332]">Fine Assessment</h3>
                            <p class="mt-0.5 text-[11px] text-gray-500">Policy suggestions are calculated from the current borrowing and fine policies.</p>
                        </div>
                        <span class="rounded-full bg-white px-2.5 py-1 text-[11px] font-medium text-gray-600">
                            {{ returnTarget.overdueDays }} overdue day(s)
                        </span>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="overdue-fine-amount" class="mb-1 block text-xs font-medium text-gray-700">Overdue Fine Amount (₱)</label>
                            <div :class="['flex overflow-hidden rounded-lg border bg-white focus-within:ring-2', returnErrors.overdue_fine_amount ? 'border-red-400 focus-within:ring-red-100' : 'border-stone-200 focus-within:border-[#40916C] focus-within:ring-[#D8F3DC]']">
                                <span class="flex items-center border-r border-stone-100 px-3 text-sm text-gray-500">₱</span>
                                <input id="overdue-fine-amount" v-model="returnForm.overdue_fine_amount" type="number" min="0" max="99999999.99" step="0.01" inputmode="decimal" class="w-full min-w-0 px-3 py-2 text-sm outline-none" @input="clearReturnFieldError('overdue_fine_amount')" />
                            </div>
                            <p class="mt-1 text-[11px] text-gray-500">Suggested: {{ formatPeso(suggestedOverdueFine(returnTarget)) }} at {{ formatPeso(props.settings.overdueRate) }} per day.</p>
                            <p v-if="returnErrors.overdue_fine_amount" role="alert" class="mt-1 text-xs text-red-600">{{ returnErrors.overdue_fine_amount }}</p>
                        </div>

                        <div v-if="returnForm.book_condition !== 'Good Condition'">
                            <label for="condition-fine-amount" class="mb-1 block text-xs font-medium text-gray-700">{{ returnForm.book_condition }} Book Fine Amount (₱)</label>
                            <div :class="['flex overflow-hidden rounded-lg border bg-white focus-within:ring-2', returnErrors.condition_fine_amount ? 'border-red-400 focus-within:ring-red-100' : 'border-stone-200 focus-within:border-[#40916C] focus-within:ring-[#D8F3DC]']">
                                <span class="flex items-center border-r border-stone-100 px-3 text-sm text-gray-500">₱</span>
                                <input id="condition-fine-amount" v-model="returnForm.condition_fine_amount" type="number" min="0" max="99999999.99" step="0.01" inputmode="decimal" class="w-full min-w-0 px-3 py-2 text-sm outline-none" @input="clearReturnFieldError('condition_fine_amount')" />
                            </div>
                            <p class="mt-1 text-[11px] text-gray-500">
                                Suggested: {{ formatPeso(conditionFine(returnForm.book_condition, returnTarget)) }}
                                <span v-if="(returnForm.book_condition === 'Destroyed' && props.settings.fineSettings.use_replacement_cost_for_destroyed) || (returnForm.book_condition === 'Lost' && props.settings.fineSettings.use_replacement_cost_for_lost)">based on book replacement cost.</span>
                                <span v-else>from Fine Policy.</span>
                            </p>
                            <p v-if="returnErrors.condition_fine_amount" role="alert" class="mt-1 text-xs text-red-600">{{ returnErrors.condition_fine_amount }}</p>
                        </div>
                    </div>

                    <div v-if="hasFineOverride">
                        <label for="fine-override-reason" class="mb-1 block text-xs font-medium text-gray-700">Fine Adjustment Reason *</label>
                        <textarea id="fine-override-reason" v-model="returnForm.fine_override_reason" required maxlength="1000" rows="2" placeholder="Explain why the policy-calculated fine is being adjusted..." :class="['w-full rounded-lg border bg-white p-3 text-sm focus:outline-none', returnErrors.fine_override_reason ? 'border-red-400 focus:border-red-500' : 'border-stone-200 focus:border-[#40916C]']" @input="clearReturnFieldError('fine_override_reason')" />
                        <p v-if="returnErrors.fine_override_reason" role="alert" class="mt-1 text-xs text-red-600">{{ returnErrors.fine_override_reason }}</p>
                    </div>

                    <div class="flex items-center justify-between border-t border-stone-200 pt-3">
                        <span class="text-sm font-semibold text-gray-700">Total Fine Amount</span>
                        <span class="text-lg font-bold tabular-nums text-[#1B4332]">{{ formatPeso(returnFineTotal) }}</span>
                    </div>
                </section>

                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" :disabled="processing" @click="closeReturn" class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-semibold disabled:opacity-50">Cancel</button>
                    <button type="submit" :disabled="processing" class="rounded-xl bg-[#1B4332] px-4 py-2 text-xs font-semibold text-white hover:bg-[#40916C] disabled:opacity-50">
                        {{ processing ? 'Processing...' : 'Confirm Return' }}
                    </button>
                </div>
            </form>
        </div>

        <div v-if="rejectTarget" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <form class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl" novalidate @submit.prevent="prepareReject">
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
        <ConfirmModal
            :open="returnConfirmOpen"
            :title="`Confirm return for ${returnTarget?.bookTitle}?`"
            :record-name="returnTarget?.returnId"
            :description="returnConfirmationDescription"
            confirm-label="Confirm Return"
            variant="warning"
            :loading="processing"
            :error="returnError"
            @close="returnConfirmOpen = false"
            @confirm="confirmReturn"
        />
        <ConfirmModal
            :open="rejectConfirmOpen"
            title="Reject return request?"
            :record-name="rejectTarget?.returnId"
            :description="`Reject the return request for ${rejectTarget?.bookTitle}? Reason: ${rejectReason}`"
            confirm-label="Reject Request"
            variant="destructive"
            :loading="processing"
            :error="rejectError"
            @close="rejectConfirmOpen = false"
            @confirm="confirmReject"
        />
    </AdminLayout>
</template>
