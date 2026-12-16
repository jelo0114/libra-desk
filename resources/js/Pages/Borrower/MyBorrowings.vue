<script setup>
import { ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useInertiaPolling } from '@/Composables/useInertiaPolling';

const props = defineProps({ borrowings: { type: Array, default: () => [] } });
const page = usePage();
const returnTarget = ref(null);
const requestError = ref('');
const isSubmitting = ref(false);
const resetReturnRequest = () => {
    returnTarget.value = null;
    requestError.value = '';
};

const closeReturnRequest = () => {
    if (isSubmitting.value) return;
    resetReturnRequest();
};

const submitReturnRequest = () => {
    if (!returnTarget.value || isSubmitting.value) return;

    isSubmitting.value = true;
    requestError.value = '';
    router.post('/borrower_dashboard/returns', { borrowing_id: returnTarget.value.id }, {
        preserveScroll: true,
        onSuccess: () => {
            resetReturnRequest();
        },
        onError: (errors) => {
            requestError.value = Object.values(errors).flat().join(' ') || 'Unable to submit your return request.';
        },
        onFinish: () => {
            isSubmitting.value = false;
        },
    });
};

useInertiaPolling(['borrowings'], { enabled: () => !isSubmitting.value });
</script>

<template>
    <Head title="My Borrowings" />
    <BorrowerLayout title="My Borrowings">
        <div class="space-y-5">
            <div v-if="page.props.flash?.status" role="status" class="rounded-xl border border-[#40916C]/30 bg-white px-4 py-3 text-sm font-medium text-[#1B4332]">{{ page.props.flash.status }}</div>
            <div v-if="requestError || page.props.errors?.borrowing_id" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ requestError || page.props.errors?.borrowing_id }}</div>

            <EmptyState v-if="borrowings.length === 0" title="No active borrowings" description="Books you borrow will appear here once released by the librarian." />
            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr><th class="px-5 py-3.5">Transaction</th><th class="px-5 py-3.5">Book Title</th><th class="px-5 py-3.5">Author</th><th class="px-5 py-3.5">Borrowed Date</th><th class="px-5 py-3.5">Due Date</th><th class="px-5 py-3.5">Remaining Days</th><th class="px-5 py-3.5">Status</th><th class="px-5 py-3.5 text-right">Action</th></tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="item in borrowings" :key="item.id" class="hover:bg-[#F8F5EE]/40">
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-[#1B4332]">{{ item.transactionId }}</td>
                            <td class="px-5 py-3.5 font-medium text-[#1F2937]">{{ item.bookTitle }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-600">{{ item.author }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">{{ item.borrowedDate }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">{{ item.dueDate }}</td>
                            <td class="px-5 py-3.5 text-xs font-semibold" :class="item.remainingDays < 0 ? 'text-red-600' : 'text-[#1B4332]'">
                                {{ item.remainingDays < 0 ? `${Math.abs(item.remainingDays)} days overdue` : `${item.remainingDays} days` }}
                            </td>
                            <td class="px-5 py-3.5"><StatusBadge :status="item.status" /></td>
                            <td class="px-5 py-3.5 text-right">
                                <button
                                    v-if="!item.returnPending"
                                    type="button"
                                    @click="returnTarget = item; requestError = ''"
                                    class="rounded-xl bg-[#1B4332] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#40916C]"
                                >
                                    Request Return
                                </button>
                                <span v-else class="text-xs font-medium text-amber-700">Return Pending</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-if="returnTarget" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4 backdrop-blur-[1px]" role="dialog" aria-modal="true" aria-labelledby="return-request-title">
            <form class="my-auto w-full max-w-xl space-y-4 rounded-2xl bg-white p-5 shadow-xl sm:p-6" @submit.prevent="submitReturnRequest">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#40916C]">{{ returnTarget.transactionId }}</p>
                    <h2 id="return-request-title" class="mt-1 font-serif text-lg font-semibold text-[#1B4332]">Submit return request?</h2>
                    <p class="mt-1 text-sm text-gray-600">Request to return “{{ returnTarget.bookTitle }}”. The book remains active until an administrator inspects and confirms the return.</p>
                </div>

                <div class="flex justify-end gap-2 border-t border-stone-100 pt-4">
                    <button type="button" :disabled="isSubmitting" @click="closeReturnRequest" class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-semibold disabled:opacity-50">Cancel</button>
                    <button type="submit" :disabled="isSubmitting" class="rounded-xl bg-[#1B4332] px-4 py-2 text-xs font-semibold text-white hover:bg-[#40916C] disabled:opacity-50">
                        {{ isSubmitting ? 'Submitting...' : 'Submit Return Request' }}
                    </button>
                </div>
            </form>
        </div>
    </BorrowerLayout>
</template>
