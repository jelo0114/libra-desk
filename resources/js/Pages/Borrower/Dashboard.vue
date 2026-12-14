<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import LibraLogo from '@/Components/LibraLogo.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import { BookOpenCheck, Calendar, LogOut, Search, User } from 'lucide-vue-next';

defineProps({
    borrower: {
        type: Object,
        required: true,
    },
});

const logoutOpen = ref(false);
const logoutError = ref('');
const loggingOut = ref(false);

const logout = () => {
    if (loggingOut.value) return;
    loggingOut.value = true;
    logoutError.value = '';
    router.post('/logout', {}, {
        onError: () => { logoutError.value = 'Unable to log out. Please try again.'; },
        onFinish: () => { loggingOut.value = false; },
    });
};
</script>

<template>
    <Head title="Borrower Dashboard" />

    <div class="min-h-screen bg-[#F8F5EE] text-[#1F2937]">
        <!-- Top Bar -->
        <header class="border-b border-stone-200/80 bg-white/90 backdrop-blur-sm">
            <div class="flex max-w-6xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
                <LibraLogo variant="dark" compact />

                <div class="flex items-center gap-4">
                    <div class="hidden sm:flex items-center gap-2 rounded-full bg-[#D8F3DC] px-3 py-1 text-xs font-semibold text-[#1B4332]">
                        <User class="h-3.5 w-3.5" />
                        <span>{{ borrower.role }}</span>
                    </div>

                    <button
                        type="button"
                        @click="logoutOpen = true; logoutError = ''"
                        class="inline-flex items-center gap-2 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-semibold text-[#1F2937] shadow-2xs transition hover:border-[#1B4332] hover:text-[#1B4332]"
                    >
                        <LogOut class="h-3.5 w-3.5" />
                        <span>Logout</span>
                    </button>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="rounded-2xl border border-stone-200/80 bg-white p-6 sm:p-8 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-stone-100 pb-6">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-[#40916C]">
                            Borrower Dashboard
                        </p>
                        <h1 class="mt-1 font-serif text-2xl sm:text-3xl font-semibold text-[#1B4332]">
                            Welcome, {{ borrower.name }}
                        </h1>
                        <p class="mt-1 text-sm text-gray-600">
                            Signed in as <span class="font-medium text-[#1F2937]">@{{ borrower.username }}</span>
                            <span v-if="borrower.member_since"> &middot; Member since {{ borrower.member_since }}</span>
                        </p>
                    </div>

                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-[#D8F3DC] px-3.5 py-1.5 text-xs font-semibold text-[#1B4332]">
                        <BookOpenCheck class="h-4 w-4" />
                        <span>Authenticated Borrower Session</span>
                    </span>
                </div>

                <!-- Placeholder Module Cards -->
                <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div class="rounded-xl border border-stone-200/80 bg-[#F8F5EE]/70 p-5">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#1B4332] text-[#D8F3DC]">
                            <Search class="h-4 w-4" />
                        </div>
                        <h2 class="mt-4 font-serif text-base font-semibold text-[#1F2937]">
                            Library Catalog
                        </h2>
                        <p class="mt-1 text-xs leading-relaxed text-gray-600">
                            Catalog browsing and search will appear here once the books module is connected.
                        </p>
                    </div>

                    <div class="rounded-xl border border-stone-200/80 bg-[#F8F5EE]/70 p-5">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#40916C] text-white">
                            <BookOpenCheck class="h-4 w-4" />
                        </div>
                        <h2 class="mt-4 font-serif text-base font-semibold text-[#1F2937]">
                            Borrowed Titles
                        </h2>
                        <p class="mt-1 text-xs leading-relaxed text-gray-600">
                            Active loans and borrowing history will be displayed in this workspace.
                        </p>
                    </div>

                    <div class="rounded-xl border border-stone-200/80 bg-[#F8F5EE]/70 p-5">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#D8F3DC] text-[#1B4332]">
                            <Calendar class="h-4 w-4" />
                        </div>
                        <h2 class="mt-4 font-serif text-base font-semibold text-[#1F2937]">
                            Due Dates & Holds
                        </h2>
                        <p class="mt-1 text-xs leading-relaxed text-gray-600">
                            Upcoming return reminders and reservation holds will live here.
                        </p>
                    </div>
                </div>
            </div>
        </main>
        <ConfirmModal
            :open="logoutOpen"
            title="Log out?"
            description="End your current Libra Desk session?"
            confirm-label="Log Out"
            variant="warning"
            :loading="loggingOut"
            :error="logoutError"
            @close="logoutOpen = false"
            @confirm="logout"
        />
    </div>
</template>
