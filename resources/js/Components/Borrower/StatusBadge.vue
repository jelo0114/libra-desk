<script setup>
import { computed } from 'vue';

const props = defineProps({
    status: {
        type: String,
        required: true,
    },
});

const badgeClass = computed(() => {
    switch (props.status) {
        case 'Available':
        case 'Approved':
        case 'Confirmed':
        case 'Returned':
        case 'Paid':
        case 'Active':
            return 'bg-[#D8F3DC] text-[#1B4332] border-[#40916C]/25';
        case 'Borrowed':
            return 'bg-[#1B4332]/10 text-[#1B4332] border-[#1B4332]/20';
        case 'Pending':
        case 'Due Soon':
        case 'Return Pending':
            return 'bg-amber-50 text-amber-800 border-amber-200';
        case 'Overdue':
        case 'Rejected':
        case 'Unavailable':
        case 'Unpaid':
        case 'Returned Late':
            return 'bg-red-50 text-red-700 border-red-200';
        case 'Cancelled':
        default:
            return 'bg-stone-100 text-stone-600 border-stone-200';
    }
});
</script>

<template>
    <span
        :class="[
            'inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap',
            badgeClass,
        ]"
    >
        {{ status }}
    </span>
</template>
