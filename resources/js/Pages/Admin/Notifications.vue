<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useAdminPrototype } from '@/Stores/borrowerPrototypeStore';
import { Bell, CheckCheck, Trash2 } from 'lucide-vue-next';

defineProps({ prototypeMode: { type: Boolean, default: false } });

const { state, adminUnreadCount, markAdminNotificationRead, markAllAdminNotificationsRead, deleteAdminNotification } = useAdminPrototype();
const tab = ref('all');

const displayed = computed(() =>
    tab.value === 'unread' ? state.adminNotifications.filter((n) => !n.read) : state.adminNotifications
);
</script>

<template>
    <Head title="Admin Notifications" />

    <AdminLayout title="Notifications" :prototype-mode="prototypeMode">
        <div class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs">
                <div class="flex gap-2">
                    <button type="button" @click="tab = 'all'" :class="['rounded-xl px-3.5 py-1.5 text-xs font-semibold', tab === 'all' ? 'bg-[#1B4332] text-white' : 'bg-[#F8F5EE]']">
                        All ({{ state.adminNotifications.length }})
                    </button>
                    <button type="button" @click="tab = 'unread'" :class="['rounded-xl px-3.5 py-1.5 text-xs font-semibold', tab === 'unread' ? 'bg-[#1B4332] text-white' : 'bg-[#F8F5EE]']">
                        Unread ({{ adminUnreadCount }})
                    </button>
                </div>
                <button type="button" @click="markAllAdminNotificationsRead" :disabled="adminUnreadCount === 0" class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 px-3 py-1.5 text-xs font-semibold text-[#1B4332] disabled:opacity-50">
                    <CheckCheck class="h-3.5 w-3.5" /> Mark All as Read
                </button>
            </div>

            <EmptyState v-if="displayed.length === 0" title="No notifications" />

            <div v-else class="space-y-2.5">
                <div
                    v-for="notif in displayed"
                    :key="notif.id"
                    :class="['flex items-start justify-between gap-4 rounded-2xl border p-4 shadow-2xs', notif.read ? 'border-stone-200/80 bg-white' : 'border-[#40916C]/40 bg-[#D8F3DC]/25']"
                >
                    <div class="flex items-start gap-3">
                        <Bell class="mt-0.5 h-4 w-4 shrink-0 text-[#1B4332]" />
                        <div>
                            <p class="text-sm font-semibold">{{ notif.title }}</p>
                            <p class="text-xs text-gray-600">{{ notif.message }}</p>
                            <p class="mt-1 text-[11px] text-gray-400">{{ notif.category }} &middot; {{ notif.date }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button v-if="!notif.read" type="button" @click="markAdminNotificationRead(notif.id)" class="rounded-lg border border-stone-200 bg-white px-2.5 py-1 text-xs font-semibold text-[#1B4332]">Mark as Read</button>
                        <button type="button" @click="deleteAdminNotification(notif.id)" class="rounded-lg p-1.5 text-gray-400 hover:bg-red-50 hover:text-red-600"><Trash2 class="h-4 w-4" /></button>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
