<script setup>
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useBorrowerPrototype } from '@/Stores/borrowerPrototypeStore';

defineProps({ prototypeMode: { type: Boolean, default: false } });

const { computedBorrowings, requestReturn } = useBorrowerPrototype();
const returnTarget = ref(null);
</script>

<template>
    <Head title="My Borrowings" />

    <BorrowerLayout title="My Borrowings" :prototype-mode="prototypeMode">
        <EmptyState
            v-if="computedBorrowings.length === 0"
            title="No active borrowings"
            description="Books you borrow will appear here once released by the librarian."
        />

        <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase tracking-wider text-gray-500">
                    <tr>
                        <th class="px-5 py-3.5">Book Title</th>
                        <th class="px-5 py-3.5">Author</th>
                        <th class="px-5 py-3.5">Borrowed Date</th>
                        <th class="px-5 py-3.5">Due Date</th>
                        <th class="px-5 py-3.5">Remaining Days</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    <tr v-for="item in computedBorrowings" :key="item.id" class="hover:bg-[#F8F5EE]/40">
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
                                type="button"
                                :disabled="item.status === 'Return Pending'"
                                @click="returnTarget = item"
                                class="rounded-xl bg-[#1B4332] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#40916C] disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {{ item.status === 'Return Pending' ? 'Return Pending' : 'Request Return' }}
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <ConfirmModal
            :open="!!returnTarget"
            title="Request Book Return"
            :message="`Submit a return request for '${returnTarget?.bookTitle}'? The book will remain active until an administrator confirms its return.`"
            confirm-label="Submit Return Request"
            @close="returnTarget = null"
            @confirm="requestReturn(returnTarget.id); returnTarget = null"
        />
    </BorrowerLayout>
</template>
