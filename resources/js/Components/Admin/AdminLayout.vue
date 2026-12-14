<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import LibraLogo from '@/Components/LibraLogo.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import { dismissToast, useAdminPrototype } from '@/Stores/borrowerPrototypeStore';
import {
    Activity,
    AlertTriangle,
    Bell,
    BookCopy,
    BookOpen,
    ChevronDown,
    ClipboardList,
    FileBarChart2,
    FolderTree,
    LayoutDashboard,
    LogOut,
    Menu,
    Receipt,
    Settings,
    Undo2,
    User,
    Users,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    title: {
        type: String,
        required: true,
    },
    prototypeMode: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const adminPrototype = useAdminPrototype();
const { state } = adminPrototype;
const isPrototypePage = computed(
    () => props.prototypeMode || page.url.startsWith('/prototype/admin_dashboard')
);
const toasts = computed(() => isPrototypePage.value ? adminPrototype.toasts.value : []);
const adminUnreadCount = computed(() =>
    isPrototypePage.value
        ? adminPrototype.adminUnreadCount.value
        : (page.props.unreadNotificationsCount ?? 0)
);
const compactLayout = computed(() =>
    page.props.userSettings?.accountPreferences?.compact_layout === true
);
const pendingRequestsCount = computed(() =>
    page.props.summary?.pendingBorrowingRequests
        ?? (isPrototypePage.value ? adminPrototype.pendingRequestsCount.value : 0)
);
const pendingReturnsCount = computed(() =>
    page.props.summary?.pendingReturnRequests
        ?? (isPrototypePage.value ? adminPrototype.pendingReturnsCount.value : 0)
);

const sidebarOpen = ref(false);
const profileDropdownOpen = ref(false);
const notificationDropdownOpen = ref(false);
const logoutConfirmOpen = ref(false);
const logoutProcessing = ref(false);
const notificationPreview = computed(() => page.props.notificationsPreview ?? []);

const basePrefix = computed(() =>
    props.prototypeMode || page.url.startsWith('/prototype/admin_dashboard')
        ? '/prototype/admin_dashboard'
        : '/admin_dashboard'
);

const formatPhtNow = () =>
    new Intl.DateTimeFormat('en-PH', {
        timeZone: 'Asia/Manila',
        weekday: 'short',
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: true,
    }).format(new Date()) + ' PHT';

const todayFormatted = ref(formatPhtNow());
let clockTimer = null;

onMounted(() => {
    clockTimer = setInterval(() => {
        todayFormatted.value = formatPhtNow();
    }, 1000);
});

onUnmounted(() => {
    if (clockTimer) clearInterval(clockTimer);
});

const navGroups = computed(() => [
    {
        label: 'Overview',
        items: [
            { name: 'Dashboard', href: `${basePrefix.value}`, icon: LayoutDashboard, exact: true },
        ],
    },
    {
        label: 'Library Management',
        items: [
            { name: 'Books', href: `${basePrefix.value}/books`, icon: BookOpen },
            { name: 'Categories', href: `${basePrefix.value}/categories`, icon: FolderTree },
            { name: 'Borrowers', href: `${basePrefix.value}/borrowers`, icon: Users },
        ],
    },
    {
        label: 'Transactions',
        items: [
            {
                name: 'Borrowing Requests',
                href: `${basePrefix.value}/requests`,
                icon: ClipboardList,
                badge: pendingRequestsCount.value,
            },
            { name: 'Active Borrowings', href: `${basePrefix.value}/borrowings`, icon: BookCopy },
            {
                name: 'Return Requests',
                href: `${basePrefix.value}/returns`,
                icon: Undo2,
                badge: pendingReturnsCount.value,
            },
            { name: 'Overdue Books', href: `${basePrefix.value}/overdue`, icon: AlertTriangle },
            { name: 'Fines', href: `${basePrefix.value}/fines`, icon: Receipt },
        ],
    },
    {
        label: 'Monitoring',
        items: [
            { name: 'Reports', href: `${basePrefix.value}/reports`, icon: FileBarChart2 },
            { name: 'Activity Logs', href: `${basePrefix.value}/activity-logs`, icon: Activity },
        ],
    },
    {
        label: 'Account and System',
        items: [
            { name: 'Settings', href: `${basePrefix.value}/settings`, icon: Settings },
            { name: 'Profile', href: `${basePrefix.value}/profile`, icon: User },
        ],
    },
]);

const isActive = (item) => {
    const current = page.url.split('?')[0];
    if (item.exact) return current === item.href;
    return current.startsWith(item.href);
};

const displayName = computed(
    () => page.props.auth?.user?.name
        || (isPrototypePage.value ? state.adminProfile.name : 'Administrator')
);

const initials = computed(() =>
    displayName.value
        .split(' ')
        .map((n) => n[0])
        .join('')
        .slice(0, 2)
        .toUpperCase()
);

const logout = () => {
    if (props.prototypeMode || page.url.startsWith('/prototype/')) {
        router.visit('/login');
        return;
    }
    logoutConfirmOpen.value = true;
};

const confirmLogout = () => {
    if (logoutProcessing.value) return;
    logoutProcessing.value = true;
    router.post('/logout', {}, {
        onSuccess: () => { logoutConfirmOpen.value = false; },
        onFinish: () => { logoutProcessing.value = false; },
    });
};

const markAllNotificationsRead = () => router.patch(`${basePrefix.value}/notifications/read-all`, {}, { preserveScroll: true });
const openNotification = (notification) =>
    router.patch(`${basePrefix.value}/notifications/${notification.id}/read`, {}, { preserveScroll: true });
</script>

<template>
    <div class="flex h-screen overflow-hidden bg-[#F8F5EE] text-[#1F2937]">
        <div
            v-if="sidebarOpen"
            class="fixed inset-0 z-30 bg-black/35 lg:hidden"
            @click="sidebarOpen = false"
        />

        <!-- Collapsible Sidebar -->
        <aside
            :class="[
                'fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-[#1B4332] text-white transition-transform duration-200 lg:translate-x-0 print:hidden',
                sidebarOpen ? 'translate-x-0' : '-translate-x-full',
            ]"
        >
            <div class="flex items-center justify-between border-b border-white/10 px-5 py-4">
                <LibraLogo variant="light" compact :show-tagline="false" />
                <button
                    type="button"
                    @click="sidebarOpen = false"
                    class="rounded-lg p-1 text-[#D8F3DC] hover:bg-white/10 lg:hidden"
                >
                    <X class="h-5 w-5" />
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
                <div v-for="group in navGroups" :key="group.label">
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-[#D8F3DC]/60">
                        {{ group.label }}
                    </p>
                    <div class="mt-1.5 space-y-0.5">
                        <Link
                            v-for="item in group.items"
                            :key="item.href"
                            :href="item.href"
                            @click="sidebarOpen = false"
                            :class="[
                                'flex items-center justify-between rounded-xl px-3 py-2 text-sm font-medium transition-colors',
                                isActive(item)
                                    ? 'bg-[#40916C] text-white shadow-xs'
                                    : 'text-[#D8F3DC]/85 hover:bg-white/10 hover:text-white',
                            ]"
                        >
                            <span class="flex items-center gap-3">
                                <component :is="item.icon" class="h-4 w-4 shrink-0" />
                                <span>{{ item.name }}</span>
                            </span>
                            <span
                                v-if="item.badge"
                                class="rounded-full bg-[#D8F3DC] px-2 py-0.5 text-[11px] font-bold text-[#1B4332]"
                            >
                                {{ item.badge }}
                            </span>
                        </Link>
                    </div>
                </div>
            </nav>

            <div class="border-t border-white/10 p-3 space-y-1">
                <button
                    type="button"
                    @click="logout"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-[#D8F3DC]/90 hover:bg-white/10 hover:text-white transition-colors"
                >
                    <LogOut class="h-4 w-4" />
                    <span>Logout</span>
                </button>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex h-screen min-w-0 flex-1 flex-col overflow-y-auto lg:ml-64">
            <header class="sticky top-0 z-20 border-b border-stone-200/80 bg-white/95 backdrop-blur-sm print:hidden">
                <div class="flex items-center justify-between px-4 py-3.5 sm:px-6 lg:px-8">
                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            @click="sidebarOpen = !sidebarOpen"
                            aria-label="Toggle sidebar"
                            class="rounded-xl border border-stone-200 p-2 text-[#1F2937] hover:bg-stone-50 lg:hidden"
                        >
                            <Menu class="h-4 w-4" />
                        </button>
                        <div>
                            <h1 class="font-serif text-lg sm:text-xl font-semibold text-[#1B4332]">
                                {{ title }}
                            </h1>
                            <p class="text-[11px] text-gray-500">{{ todayFormatted }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="relative">
                            <button
                                type="button"
                                @click="notificationDropdownOpen = !notificationDropdownOpen"
                                class="relative rounded-xl border border-stone-200 bg-white p-2 text-gray-600 hover:border-[#40916C] hover:text-[#1B4332] transition-colors"
                                aria-label="Notifications"
                                :aria-expanded="notificationDropdownOpen"
                            >
                                <Bell class="h-4 w-4" />
                                <span v-if="adminUnreadCount > 0" class="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white">{{ adminUnreadCount }}</span>
                            </button>
                            <div v-if="notificationDropdownOpen" class="absolute right-0 z-30 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-stone-200 bg-white shadow-lg">
                                <div class="flex items-center justify-between border-b border-stone-100 px-4 py-3">
                                    <h2 class="text-sm font-semibold text-[#1B4332]">Notifications</h2>
                                    <button v-if="adminUnreadCount" type="button" @click="markAllNotificationsRead" class="text-xs font-medium text-[#40916C]">Mark all read</button>
                                </div>
                                <div v-if="notificationPreview.length" class="max-h-80 overflow-y-auto">
                                    <button v-for="notification in notificationPreview" :key="notification.id" type="button" @click="openNotification(notification)" class="block w-full border-b border-stone-100 px-4 py-3 text-left hover:bg-[#F8F5EE]" :class="notification.read ? 'opacity-70' : ''">
                                        <span class="flex items-center justify-between gap-2"><strong class="text-xs text-[#1F2937]">{{ notification.title }}</strong><i v-if="!notification.read" class="h-2 w-2 rounded-full bg-[#40916C]"></i></span>
                                        <span class="mt-1 block line-clamp-2 text-xs text-gray-600">{{ notification.message }}</span>
                                        <span class="mt-1 block text-[10px] text-gray-400">{{ notification.createdAt }}</span>
                                    </button>
                                </div>
                                <p v-else class="px-4 py-6 text-center text-xs text-gray-500">You're all caught up.</p>
                            </div>
                        </div>

                        <div class="relative">
                            <button
                                type="button"
                                @click="profileDropdownOpen = !profileDropdownOpen"
                                class="flex items-center gap-2.5 rounded-xl border border-stone-200 bg-white py-1.5 pl-1.5 pr-3 hover:border-[#40916C] transition-colors"
                            >
                                <img v-if="page.props.auth?.user?.profilePhotoUrl" :src="page.props.auth.user.profilePhotoUrl" alt="" class="h-7 w-7 rounded-lg object-cover" />
                                <div v-else class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#1B4332] text-xs font-bold text-[#D8F3DC]">
                                    {{ initials }}
                                </div>
                                <span class="hidden sm:inline text-xs font-semibold text-[#1F2937]">
                                    {{ displayName }}
                                </span>
                                <ChevronDown class="h-3.5 w-3.5 text-gray-400" />
                            </button>

                            <div
                                v-if="profileDropdownOpen"
                                class="absolute right-0 mt-2 w-48 rounded-xl border border-stone-200 bg-white py-1.5 shadow-lg"
                            >
                                <Link
                                    :href="`${basePrefix}/profile`"
                                    @click="profileDropdownOpen = false"
                                    class="flex items-center gap-2 px-4 py-2 text-xs font-medium text-[#1F2937] hover:bg-[#F8F5EE]"
                                >
                                    <User class="h-3.5 w-3.5 text-[#40916C]" />
                                    <span>Admin Profile</span>
                                </Link>
                                <Link
                                    :href="`${basePrefix}/settings`"
                                    @click="profileDropdownOpen = false"
                                    class="flex items-center gap-2 px-4 py-2 text-xs font-medium text-[#1F2937] hover:bg-[#F8F5EE]"
                                >
                                    <Settings class="h-3.5 w-3.5 text-[#40916C]" />
                                    <span>System Settings</span>
                                </Link>
                                <button
                                    type="button"
                                    @click="logout"
                                    class="flex w-full items-center gap-2 px-4 py-2 text-xs font-medium text-red-600 hover:bg-red-50"
                                >
                                    <LogOut class="h-3.5 w-3.5" />
                                    <span>Logout</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <main :class="['flex-1', compactLayout ? 'p-3 sm:p-4 lg:p-5' : 'p-4 sm:p-6 lg:p-8']">
                <div class="w-full">
                    <slot />
                </div>
            </main>
        </div>

        <ConfirmModal
            :open="logoutConfirmOpen"
            title="Log out?"
            description="You will be signed out of Libra Desk on this device."
            confirm-label="Log Out"
            variant="warning"
            :loading="logoutProcessing"
            @close="logoutConfirmOpen = false"
            @confirm="confirmLogout"
        />

        <!-- Toast Notifications -->
        <div class="fixed bottom-4 right-4 z-50 flex flex-col gap-2 max-w-sm print:hidden">
            <div
                v-for="toast in toasts"
                :key="toast.id"
                :class="[
                    'flex items-center justify-between gap-3 rounded-xl border px-4 py-3 text-xs font-medium shadow-lg',
                    toast.type === 'danger'
                        ? 'border-red-200 bg-red-50 text-red-800'
                        : toast.type === 'warning'
                          ? 'border-amber-200 bg-amber-50 text-amber-800'
                          : 'border-[#40916C]/30 bg-white text-[#1B4332]',
                ]"
            >
                <span>{{ toast.message }}</span>
                <button type="button" @click="dismissToast(toast.id)" class="text-gray-400 hover:text-gray-600">
                    <X class="h-3.5 w-3.5" />
                </button>
            </div>
        </div>
    </div>
</template>
