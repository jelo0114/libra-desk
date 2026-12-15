<script setup>
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { Bell, CheckCheck } from 'lucide-vue-next';
import NotificationDetailsModal from '@/Components/NotificationDetailsModal.vue';

const props = defineProps({
    notifications: { type: Array, default: () => [] },
    unreadCount: { type: Number, default: 0 },
});

const tab = ref('all');
const selectedNotification = ref(null);
const displayed = computed(() =>
    tab.value === 'unread' ? props.notifications.filter((item) => !item.read) : props.notifications
);
const markRead = (id) => router.patch(`/borrower_dashboard/notifications/${id}/read`, {}, { preserveScroll: true });
const openNotification = (notification) => {
    if (notification.actionUrl) {
        router.patch(`/borrower_dashboard/notifications/${notification.id}/read`, {}, {
            preserveScroll: true,
            onSuccess: () => router.visit(notification.actionUrl),
        });
        return;
    }

    router.patch(`/borrower_dashboard/notifications/${notification.id}/read`, {}, {
        preserveScroll: true,
        onSuccess: () => { selectedNotification.value = notification; },
    });
};
const markAllRead = () => router.patch('/borrower_dashboard/notifications/read-all', {}, { preserveScroll: true });
</script>

<template>
    <Head title="Notifications" />

    <BorrowerLayout title="Notifications">
        <div class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs">
                <div class="flex gap-2">
                    <button type="button" @click="tab = 'all'" :class="['rounded-xl px-3.5 py-1.5 text-xs font-semibold', tab === 'all' ? 'bg-[#1B4332] text-white' : 'bg-[#F8F5EE]']">
                        All ({{ notifications.length }})
                    </button>
                    <button type="button" @click="tab = 'unread'" :class="['rounded-xl px-3.5 py-1.5 text-xs font-semibold', tab === 'unread' ? 'bg-[#1B4332] text-white' : 'bg-[#F8F5EE]']">
                        Unread ({{ unreadCount }})
                    </button>
                </div>
                <button type="button" @click="markAllRead" :disabled="unreadCount === 0" class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 px-3 py-1.5 text-xs font-semibold text-[#1B4332] disabled:opacity-50">
                    <CheckCheck class="h-3.5 w-3.5" /> Mark All as Read
                </button>
            </div>

            <EmptyState v-if="displayed.length === 0" title="No notifications" description="You're all caught up." />

            <div v-else class="space-y-2.5">
                <div v-for="notification in displayed" :key="notification.id" :class="['flex items-start justify-between gap-4 rounded-2xl border p-4 shadow-2xs', notification.read ? 'border-stone-200/80 bg-white' : 'border-[#40916C]/40 bg-[#D8F3DC]/25']">
                    <button type="button" class="flex items-start gap-3 text-left" @click="openNotification(notification)">
                        <Bell class="mt-0.5 h-4 w-4 shrink-0 text-[#1B4332]" />
                        <div>
                            <p class="text-sm font-semibold">{{ notification.title }}</p>
                            <p class="text-xs text-gray-600">{{ notification.message }}</p>
                            <p class="mt-1 text-[11px] text-gray-400">{{ notification.type }} · {{ notification.date }}</p>
                        </div>
                    </button>
                    <button v-if="!notification.read" type="button" @click="markRead(notification.id)" class="shrink-0 rounded-lg border border-stone-200 bg-white px-2.5 py-1 text-xs font-semibold text-[#1B4332]">
                        Mark as Read
                    </button>
                </div>
            </div>
            <NotificationDetailsModal :notification="selectedNotification" @close="selectedNotification = null" />
        </div>
    </BorrowerLayout>
</template>
