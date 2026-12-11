<script setup>
import { Head, router } from '@inertiajs/vue3';
import LibraLogo from '@/Components/LibraLogo.vue';
import { LogOut, ShieldCheck, UserCheck, Users } from 'lucide-vue-next';

defineProps({
    admin: {
        type: Object,
        required: true,
    },
    stats: {
        type: Object,
        required: true,
    },
});

const logout = () => {
    router.post('/logout');
};
</script>

<template>
    <Head title="Admin Dashboard" />

    <div class="min-h-screen bg-[#F8F5EE] text-[#1F2937]">
        <!-- Top Bar -->
        <header class="border-b border-[#1B4332]/15 bg-[#1B4332] text-white">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
                <LibraLogo variant="light" compact />

                <div class="flex items-center gap-4">
                    <div class="hidden sm:flex items-center gap-2 rounded-full border border-[#D8F3DC]/25 bg-[#40916C]/30 px-3 py-1 text-xs font-semibold text-[#D8F3DC]">
                        <ShieldCheck class="h-3.5 w-3.5" />
                        <span>{{ admin.role }}</span>
                    </div>

                    <button
                        type="button"
                        @click="logout"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-white/20"
                    >
                        <LogOut class="h-3.5 w-3.5" />
                        <span>Logout</span>
                    </button>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="rounded-2xl border border-stone-200/80 bg-white p-6 sm:p-8 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-stone-100 pb-6">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-[#40916C]">
                            Administrator Dashboard
                        </p>
                        <h1 class="mt-1 font-serif text-2xl sm:text-3xl font-semibold text-[#1B4332]">
                            Welcome, {{ admin.name }}
                        </h1>
                        <p class="mt-1 text-sm text-gray-600">
                            Signed in as <span class="font-medium text-[#1F2937]">@{{ admin.username }}</span>
                            <span v-if="admin.member_since"> &middot; Provisioned {{ admin.member_since }}</span>
                        </p>
                    </div>

                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-[#D8F3DC] px-3.5 py-1.5 text-xs font-semibold text-[#1B4332]">
                        <ShieldCheck class="h-4 w-4" />
                        <span>Authenticated Admin Session</span>
                    </span>
                </div>

                <!-- Auth Account Summary Cards -->
                <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div class="rounded-xl border border-stone-200/80 bg-[#F8F5EE]/70 p-5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Total Accounts
                            </span>
                            <Users class="h-4 w-4 text-[#40916C]" />
                        </div>
                        <p class="mt-3 font-serif text-3xl font-semibold text-[#1B4332]">
                            {{ stats.total_accounts }}
                        </p>
                        <p class="mt-1 text-xs text-gray-500">Registered in libra_desk.users</p>
                    </div>

                    <div class="rounded-xl border border-stone-200/80 bg-[#F8F5EE]/70 p-5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Borrowers
                            </span>
                            <UserCheck class="h-4 w-4 text-[#40916C]" />
                        </div>
                        <p class="mt-3 font-serif text-3xl font-semibold text-[#1B4332]">
                            {{ stats.borrower_count }}
                        </p>
                        <p class="mt-1 text-xs text-gray-500">Active Borrower accounts</p>
                    </div>

                    <div class="rounded-xl border border-stone-200/80 bg-[#F8F5EE]/70 p-5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Administrators
                            </span>
                            <ShieldCheck class="h-4 w-4 text-[#1B4332]" />
                        </div>
                        <p class="mt-3 font-serif text-3xl font-semibold text-[#1B4332]">
                            {{ stats.admin_count }}
                        </p>
                        <p class="mt-1 text-xs text-gray-500">Provisioned via Artisan CLI</p>
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>
