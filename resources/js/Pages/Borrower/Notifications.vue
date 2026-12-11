<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useBorrowerPrototype } from '@/Stores/borrowerPrototypeStore';
import { Bell, CheckCheck, Trash2 } from 'lucide-vue-next';

defineProps({ prototypeMode: { type: Boolean, default: false } });

const {
    state,
    unreadNotificationsCount,
    markNotificationRead,
    markAllNotificationsRead,
    deleteNotification,
} = useBorrowerPrototype();

const tab = ref('all');

const displayedNotifications = computed(() =>
    tab.value === 'unread'
        ? state.notifications.filter((n) => !n.read)
        : state.notifications
);
</script>

<template>
    <Head title="Notifications" />

    <BorrowerLayout title="Notifications" :prototype-mode="prototypeMode">
        <div v-if="prototypeMode" class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs">
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="tab = 'all'"
                        :class="[
                            'rounded-xl px-3.5 py-1.5 text-xs font-semibold transition',
                            tab === 'all' ? 'bg-[#1B4332] text-white' : 'bg-[#F8F5EE] text-[#1F2937]',
                        ]"
                    >
                        All Notifications ({{ state.notifications.length }})
                    </button>
                    <button
                        type="button"
                        @click="tab = 'unread'"
                        :class="[
                            'rounded-xl px-3.5 py-1.5 text-xs font-semibold transition',
                            tab === 'unread' ? 'bg-[#1B4332] text-white' : 'bg-[#F8F5EE] text-[#1F2937]',
                        ]"
                    >
                        Unread ({{ unreadNotificationsCount }})
                    </button>
                </div>

                <button
                    type="button"
                    @click="markAllNotificationsRead"
                    :disabled="unreadNotificationsCount === 0"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 px-3 py-1.5 text-xs font-semibold text-[#1B4332] hover:bg-[#F8F5EE] disabled:opacity-50"
                >
                    <CheckCheck class="h-3.5 w-3.5" />
                    <span>Mark All as Read</span>
                </button>
            </div>

            <EmptyState
                v-if="displayedNotifications.length === 0"
                title="No notifications"
                description="You're all caught up."
            />

            <div v-else class="space-y-2.5">
                <div
                    v-for="notif in displayedNotifications"
                    :key="notif.id"
                    :class="[
                        'flex items-start justify-between gap-4 rounded-2xl border p-4 shadow-2xs transition',
                        notif.read ? 'border-stone-200/80 bg-white' : 'border-[#40916C]/40 bg-[#D8F3DC]/25',
                    ]"
                >
                    <div class="flex items-start gap-3">
                        <Bell class="mt-0.5 h-4 w-4 shrink-0 text-[#1B4332]" />
                        <div>
                            <div class="flex items-center gap-2">
                                <p class="text-sm font-semibold text-[#1F2937]">{{ notif.title }}</p>
                                <span v-if="!notif.read" class="h-2 w-2 rounded-full bg-[#40916C]" />
                            </div>
                            <p class="mt-0.5 text-xs text-gray-600">{{ notif.message }}</p>
                            <p class="mt-1 text-[11px] text-gray-400">{{ notif.date }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            v-if="!notif.read"
                            type="button"
                            @click="markNotificationRead(notif.id)"
                            class="rounded-lg border border-stone-200 bg-white px-2.5 py-1 text-xs font-semibold text-[#1B4332] hover:bg-stone-50"
                        >
                            Mark as Read
                        </button>
                        <button
                            type="button"
                            @click="deleteNotification(notif.id)"
                            class="rounded-lg p-1.5 text-gray-400 hover:bg-red-50 hover:text-red-600"
                            aria-label="Delete notification"
                        >
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <EmptyState
            v-else
            title="Notifications are unavailable"
            description="This database does not include notification storage. Request decisions and rejection reasons remain available in My Requests."
        />
    </BorrowerLayout>
</template>
