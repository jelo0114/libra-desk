<script setup>
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useBorrowerPrototype } from '@/Stores/borrowerPrototypeStore';

defineProps({ prototypeMode: { type: Boolean, default: false } });

const { state, cancelReturnRequest } = useBorrowerPrototype();
const detailItem = ref(null);
const cancelTarget = ref(null);
</script>

<template>
    <Head title="Return Requests" />

    <BorrowerLayout title="Return Requests" :prototype-mode="prototypeMode">
        <EmptyState
            v-if="state.returnRequests.length === 0"
            title="No return requests submitted"
            description="Return requests you submit from My Borrowings will appear here."
        />

        <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase tracking-wider text-gray-500">
                    <tr>
                        <th class="px-5 py-3.5">Return Request ID</th>
                        <th class="px-5 py-3.5">Book Title</th>
                        <th class="px-5 py-3.5">Request Date</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    <tr v-for="ret in state.returnRequests" :key="ret.id" class="hover:bg-[#F8F5EE]/40">
                        <td class="px-5 py-3.5 font-mono text-xs font-semibold text-[#1B4332]">{{ ret.id }}</td>
                        <td class="px-5 py-3.5 font-medium text-[#1F2937]">{{ ret.bookTitle }}</td>
                        <td class="px-5 py-3.5 text-xs text-gray-500">{{ ret.requestDate }}</td>
                        <td class="px-5 py-3.5"><StatusBadge :status="ret.status" /></td>
                        <td class="px-5 py-3.5 text-right space-x-2">
                            <button
                                type="button"
                                @click="detailItem = ret"
                                class="rounded-lg border border-stone-200 px-2.5 py-1 text-xs font-semibold text-[#1F2937] hover:bg-stone-50"
                            >
                                Details
                            </button>
                            <button
                                v-if="ret.status === 'Pending'"
                                type="button"
                                @click="cancelTarget = ret"
                                class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700 hover:bg-red-100"
                            >
                                Cancel
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <ConfirmModal
            :open="!!detailItem"
            :title="`Return Request ${detailItem?.id}`"
            :message="`${detailItem?.bookTitle} — Status: ${detailItem?.status}. ${detailItem?.notes || ''}`"
            confirm-label="OK"
            @close="detailItem = null"
            @confirm="detailItem = null"
        />

        <ConfirmModal
            :open="!!cancelTarget"
            title="Cancel Return Request"
            :message="`Cancel pending return request ${cancelTarget?.id} for '${cancelTarget?.bookTitle}'?`"
            confirm-label="Cancel Return Request"
            danger
            @close="cancelTarget = null"
            @confirm="cancelReturnRequest(cancelTarget.id); cancelTarget = null"
        />
    </BorrowerLayout>
</template>
