<script setup>
import { computed, onUnmounted, reactive, ref, watch } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import { useInertiaPolling } from '@/Composables/useInertiaPolling';
import { ImagePlus, Search, X } from 'lucide-vue-next';

const props = defineProps({
    returnRequests: { type: Array, required: true },
    settings: { type: Object, required: true },
});

const page = usePage();
const search = ref('');
const statusFilter = ref('All');
const dateFilter = ref('');
const detailReturn = ref(null);
const previewImage = ref(null);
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
const evidenceFiles = ref([]);
const evidenceInput = ref(null);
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
const evidenceFor = (item) => item?.evidenceImages ?? [];
const evidenceError = computed(() => {
    const field = Object.keys(returnErrors.value).find((key) => key === 'evidence' || key.startsWith('evidence.'));

    return field ? returnErrors.value[field] : '';
});
const clearEvidenceFiles = () => {
    evidenceFiles.value.forEach(({ previewUrl }) => URL.revokeObjectURL(previewUrl));
    evidenceFiles.value = [];
    if (evidenceInput.value) evidenceInput.value.value = '';
};
const selectEvidenceFiles = (event) => {
    const selectedFiles = Array.from(event.target.files || []);
    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    const availableSlots = Math.max(0, 5 - evidenceFiles.value.length);
    const acceptedFiles = selectedFiles.filter((file) =>
        allowedTypes.includes(file.type) && file.size <= 5 * 1024 * 1024
    );
    Object.keys(returnErrors.value)
        .filter((field) => field === 'evidence' || field.startsWith('evidence.'))
        .forEach((field) => delete returnErrors.value[field]);

    if (acceptedFiles.length !== selectedFiles.length) {
        returnErrors.value.evidence = 'Choose JPG, PNG, or WEBP images up to 5 MB each.';
    } else if (selectedFiles.length > availableSlots) {
        returnErrors.value.evidence = 'You can attach up to 5 images.';
    } else {
        delete returnErrors.value.evidence;
    }

    acceptedFiles.slice(0, availableSlots).forEach((file) => {
        evidenceFiles.value.push({ file, previewUrl: URL.createObjectURL(file) });
    });
    event.target.value = '';
};
const removeEvidenceFile = (index) => {
    URL.revokeObjectURL(evidenceFiles.value[index].previewUrl);
    evidenceFiles.value.splice(index, 1);
};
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
    clearEvidenceFiles();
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
    clearEvidenceFiles();
};

const prepareConfirmReturn = () => {
    if (!returnTarget.value || processing.value) return;
    returnError.value = '';
    returnErrors.value = {};

    if (returnForm.book_condition !== 'Good Condition' && !returnForm.condition_notes.trim()) {
        returnErrors.value.condition_notes = 'Enter notes describing the book condition.';
        return;
    }

    if (returnForm.book_condition === 'Damaged' && evidenceFiles.value.length === 0) {
        returnErrors.value.evidence = 'Attach at least one image of the damage before confirming this return.';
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
        evidence: evidenceFiles.value.map(({ file }) => file),
        overdue_fine_amount: Number(returnForm.overdue_fine_amount).toFixed(2),
        condition_fine_amount: Number(returnForm.condition_fine_amount).toFixed(2),
        fine_override_reason: returnForm.fine_override_reason.trim(),
    }, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            returnConfirmOpen.value = false;
            returnTarget.value = null;
            clearEvidenceFiles();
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
onUnmounted(clearEvidenceFiles);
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

        <div v-if="detailReturn" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4 backdrop-blur-[1px]" role="dialog" aria-modal="true" aria-labelledby="return-detail-title" @click.self="detailReturn = null">
            <article class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-5 shadow-2xl sm:p-6">
                <header class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-[#40916C]">{{ detailReturn.returnId }} · {{ detailReturn.status }}</p>
                        <h2 id="return-detail-title" class="mt-1 font-serif text-xl font-semibold text-[#1B4332]">Return request details</h2>
                        <p class="mt-1 text-sm text-gray-600">{{ detailReturn.borrowerName }} · {{ detailReturn.bookTitle }}</p>
                    </div>
                    <button type="button" @click="detailReturn = null" class="rounded-lg p-2 text-gray-500 hover:bg-stone-100" aria-label="Close return details">
                        <X class="h-5 w-5" />
                    </button>
                </header>

                <section class="mt-5">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-500">Condition evidence</h3>
                    <div v-if="evidenceFor(detailReturn).length" class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <button v-for="image in evidenceFor(detailReturn)" :key="image.id" type="button" @click="previewImage = image" class="group overflow-hidden rounded-xl border border-stone-200 text-left">
                            <img :src="image.url" alt="Book condition evidence" class="h-32 w-full object-cover transition group-hover:scale-[1.02]" />
                            <span class="block px-3 py-2 text-xs font-medium text-[#1B4332]">{{ image.uploadedByName || 'Uploader not recorded' }}</span>
                        </button>
                    </div>
                    <p v-else class="mt-2 rounded-xl bg-stone-50 px-3 py-4 text-sm text-gray-500">No condition images were attached to this return request.</p>
                    <p v-if="evidenceFor(detailReturn).length" class="mt-2 text-[11px] text-gray-500">Images are supporting evidence only; inspect the physical book before recording its condition.</p>
                </section>

                <section v-if="detailReturn.bookCondition || detailReturn.conditionNotes" class="mt-5 rounded-xl border border-stone-200 p-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-500">Recorded inspection</h3>
                    <p v-if="detailReturn.bookCondition" class="mt-2 text-sm"><span class="font-medium">Condition:</span> {{ detailReturn.bookCondition }}</p>
                    <p v-if="detailReturn.conditionNotes" class="mt-1 whitespace-pre-line text-sm text-gray-600">{{ detailReturn.conditionNotes }}</p>
                </section>

                <footer class="mt-5 flex justify-end border-t border-stone-100 pt-4">
                    <button type="button" @click="detailReturn = null" class="rounded-xl bg-[#1B4332] px-4 py-2 text-sm font-semibold text-white hover:bg-[#40916C]">Close details</button>
                </footer>
            </article>
        </div>

        <div v-if="returnTarget" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-[1px]">
            <form class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-xl" novalidate @submit.prevent="prepareConfirmReturn">
                <div class="border-b border-stone-100 px-5 py-4 sm:px-6">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#40916C]">Inspect Book</p>
                    <h2 class="mt-0.5 font-serif text-lg font-semibold text-[#1B4332]">Confirm Return · {{ returnTarget.returnId }}</h2>
                    <div class="mt-2 grid grid-cols-1 gap-1 text-xs text-gray-600 sm:grid-cols-2">
                        <p><span class="text-gray-400">Borrower:</span> <span class="font-medium text-[#1F2937]">{{ returnTarget.borrowerName }}</span></p>
                        <p><span class="text-gray-400">Book:</span> <span class="font-medium text-[#1F2937]">{{ returnTarget.bookTitle }}</span></p>
                        <p><span class="text-gray-400">ISBN:</span> {{ returnTarget.isbn || '—' }}</p>
                        <p><span class="text-gray-400">Overdue:</span> {{ returnTarget.overdueDays }} day(s)</p>
                    </div>
                </div>

                <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4 sm:px-6">

                <p v-if="returnError" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ returnError }}</p>

                <section class="rounded-xl border border-stone-200 p-3">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-500">Condition evidence</h3>
                    <div v-if="evidenceFor(returnTarget).length" class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                        <button v-for="image in evidenceFor(returnTarget)" :key="image.id" type="button" @click="previewImage = image" class="overflow-hidden rounded-lg border border-stone-200 text-left">
                            <img :src="image.url" alt="Book condition evidence" class="h-24 w-full object-cover" />
                            <span class="block truncate px-2 py-1 text-[10px] font-medium text-[#1B4332]">{{ image.uploadedByName || 'Uploader not recorded' }}</span>
                        </button>
                    </div>
                    <p v-else class="mt-2 text-xs text-gray-500">No condition images are attached. Inspect the physical book before selecting its condition.</p>
                    <p v-if="evidenceFor(returnTarget).length" class="mt-2 text-[11px] text-gray-500">Images are supporting evidence only; inspect the physical book before recording its condition.</p>
                </section>

                <section class="rounded-xl border border-stone-200 p-3">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-500">Add inspection images <span v-if="returnForm.book_condition === 'Damaged'" class="text-red-600">*</span></h3>
                    <input
                        id="admin-return-evidence"
                        ref="evidenceInput"
                        type="file"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        multiple
                        class="sr-only"
                        @change="selectEvidenceFiles"
                    />
                    <button
                        type="button"
                        :disabled="evidenceFiles.length >= 5 || processing"
                        @click="evidenceInput?.click()"
                        class="mt-2 inline-flex items-center gap-2 rounded-xl border border-stone-200 px-3 py-2 text-sm font-medium text-[#1B4332] transition hover:bg-stone-50 disabled:opacity-50"
                    >
                        <ImagePlus class="h-4 w-4" />
                        Add images
                    </button>
                    <p class="mt-1 text-[11px] text-gray-500">JPG, JPEG, PNG, or WEBP · maximum 5 MB each · up to 5 images. Damage reports require at least one photo.</p>
                    <div v-if="evidenceFiles.length" class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3">
                        <div v-for="(image, index) in evidenceFiles" :key="image.previewUrl" class="relative overflow-hidden rounded-lg border border-stone-200">
                            <img :src="image.previewUrl" :alt="`Admin inspection image preview ${index + 1}`" class="h-24 w-full object-cover" />
                            <p class="truncate px-2 py-1 text-[10px] text-gray-600">{{ image.file.name }}</p>
                            <button type="button" :disabled="processing" @click="removeEvidenceFile(index)" :aria-label="`Remove ${image.file.name}`" class="absolute right-1 top-1 rounded-full bg-white/90 p-1 text-gray-700 shadow hover:bg-white disabled:opacity-50">
                                <X class="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>
                    <p v-if="evidenceError" role="alert" class="mt-2 text-xs text-red-600">{{ evidenceError }}</p>
                </section>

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
                            <CurrencyInput id="overdue-fine-amount" v-model="returnForm.overdue_fine_amount" @update:modelValue="clearReturnFieldError('overdue_fine_amount')" />
                            <p class="mt-1 text-[11px] text-gray-500">Suggested: {{ formatPeso(suggestedOverdueFine(returnTarget)) }} at {{ formatPeso(props.settings.overdueRate) }} per day.</p>
                            <p v-if="returnErrors.overdue_fine_amount" role="alert" class="mt-1 text-xs text-red-600">{{ returnErrors.overdue_fine_amount }}</p>
                        </div>

                        <div v-if="returnForm.book_condition !== 'Good Condition'">
                            <label for="condition-fine-amount" class="mb-1 block text-xs font-medium text-gray-700">{{ returnForm.book_condition }} Book Fine Amount (₱)</label>
                            <CurrencyInput id="condition-fine-amount" v-model="returnForm.condition_fine_amount" @update:modelValue="clearReturnFieldError('condition_fine_amount')" />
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

                </div>

                <div class="flex justify-end gap-2 border-t border-stone-100 bg-white px-5 py-3.5 sm:px-6">
                    <button type="button" :disabled="processing" @click="closeReturn" class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-semibold disabled:opacity-50">Cancel</button>
                    <button type="submit" :disabled="processing" class="rounded-xl bg-[#1B4332] px-4 py-2 text-xs font-semibold text-white hover:bg-[#40916C] disabled:opacity-50">
                        {{ processing ? 'Processing...' : 'Confirm Return' }}
                    </button>
                </div>
            </form>
        </div>

        <div v-if="rejectTarget" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <form class="max-h-[90vh] w-full max-w-md space-y-3 overflow-y-auto rounded-2xl bg-white p-6 shadow-xl" novalidate @submit.prevent="prepareReject">
                <h3 class="font-serif text-lg font-semibold text-[#1B4332]">Reject Return Request</h3>
                <p class="mt-1 text-xs text-gray-600">{{ rejectTarget.returnId }} · {{ rejectTarget.bookTitle }}</p>
                <section class="rounded-xl border border-stone-200 p-3">
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-gray-500">Condition evidence</h4>
                    <div v-if="evidenceFor(rejectTarget).length" class="mt-2 grid grid-cols-2 gap-2">
                        <button v-for="image in evidenceFor(rejectTarget)" :key="image.id" type="button" @click="previewImage = image" class="overflow-hidden rounded-lg border border-stone-200 text-left">
                            <img :src="image.url" alt="Book condition evidence" class="h-24 w-full object-cover" />
                            <span class="block px-2 py-1 text-[10px] font-medium text-[#1B4332]">Preview</span>
                        </button>
                    </div>
                    <p v-else class="mt-2 text-xs text-gray-500">No images were attached.</p>
                </section>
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
        <div v-if="previewImage" class="fixed inset-0 z-[70] flex items-center justify-center bg-black/80 p-4" role="dialog" aria-modal="true" aria-label="Condition evidence image preview" @click.self="previewImage = null">
            <button type="button" @click="previewImage = null" class="absolute right-4 top-4 rounded-full bg-white/10 p-2 text-white hover:bg-white/20" aria-label="Close image preview">
                <X class="h-6 w-6" />
            </button>
            <img :src="previewImage.url" alt="Full-size book condition evidence" class="max-h-[90vh] max-w-full rounded-xl object-contain shadow-2xl" />
        </div>
    </AdminLayout>
</template>
