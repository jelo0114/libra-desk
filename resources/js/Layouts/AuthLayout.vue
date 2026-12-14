<script setup>
import LibraLogo from '@/Components/LibraLogo.vue';
import loginLogo from '../../../image/Magellan Logo.png';
import { BookMarked, Library, ShieldCheck } from 'lucide-vue-next';

defineProps({
    portal: {
        type: String,
        default: 'borrower', // 'borrower' | 'admin'
    },
});
</script>

<template>
    <div class="min-h-screen bg-[#F8F5EE] text-[#1F2937] flex flex-col lg:flex-row">
        <!-- Left Academic Visual Panel -->
        <aside
            class="relative hidden lg:flex lg:w-[44%] xl:w-[42%] flex-col justify-between overflow-hidden bg-[#1B4332] p-12 text-white"
        >
            <!-- Subtle academic architectural / library pattern -->
            <div class="pointer-events-none absolute inset-0 opacity-15">
                <svg class="h-full w-full" viewBox="0 0 600 800" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="520" cy="120" r="180" stroke="#D8F3DC" stroke-width="1.5" />
                    <circle cx="520" cy="120" r="120" stroke="#40916C" stroke-width="1.5" />
                    <path d="M80 760V520C80 431.634 151.634 360 240 360C328.366 360 400 431.634 400 520V760" stroke="#D8F3DC" stroke-width="1.5" />
                    <path d="M130 760V535C130 474.249 179.249 425 240 425C300.751 425 350 474.249 350 535V760" stroke="#40916C" stroke-width="1.5" />
                    <!-- Stylized minimalist bookshelves -->
                    <line x1="150" y1="600" x2="330" y2="600" stroke="#D8F3DC" stroke-width="2" />
                    <rect x="165" y="542" width="16" height="58" rx="2" stroke="#D8F3DC" stroke-width="1.5" />
                    <rect x="186" y="550" width="14" height="50" rx="2" stroke="#D8F3DC" stroke-width="1.5" />
                    <rect x="205" y="536" width="18" height="64" rx="2" stroke="#40916C" stroke-width="1.5" />
                    <rect x="228" y="548" width="15" height="52" rx="2" stroke="#D8F3DC" stroke-width="1.5" />
                    <rect x="249" y="540" width="20" height="60" rx="2" stroke="#D8F3DC" stroke-width="1.5" />
                    <rect x="275" y="552" width="14" height="48" rx="2" stroke="#40916C" stroke-width="1.5" />
                    <rect x="294" y="544" width="16" height="56" rx="2" stroke="#D8F3DC" stroke-width="1.5" />
                    <line x1="150" y1="680" x2="330" y2="680" stroke="#D8F3DC" stroke-width="2" />
                    <rect x="170" y="628" width="18" height="52" rx="2" stroke="#40916C" stroke-width="1.5" />
                    <rect x="193" y="620" width="16" height="60" rx="2" stroke="#D8F3DC" stroke-width="1.5" />
                    <rect x="215" y="632" width="14" height="48" rx="2" stroke="#D8F3DC" stroke-width="1.5" />
                    <rect x="235" y="622" width="20" height="58" rx="2" stroke="#D8F3DC" stroke-width="1.5" />
                    <rect x="262" y="630" width="16" height="50" rx="2" stroke="#40916C" stroke-width="1.5" />
                </svg>
            </div>

            <div class="relative z-10">
                <img :src="loginLogo" alt="Magellan Solutions logo" class="block h-auto w-full max-w-[250px] object-contain object-left" />
            </div>

            <div class="relative z-10 max-w-md space-y-6">
                <div
                    class="inline-flex items-center gap-2 rounded-full border border-[#D8F3DC]/25 bg-[#40916C]/25 px-3.5 py-1 text-xs font-medium text-[#D8F3DC]"
                >
                    <ShieldCheck v-if="portal === 'admin'" class="h-3.5 w-3.5" />
                    <Library v-else class="h-3.5 w-3.5" />
                    <span>{{ portal === 'admin' ? 'Restricted Administrative Access' : 'Academic Library Access' }}</span>
                </div>

                <h2 class="font-serif text-3xl xl:text-4xl font-semibold leading-tight text-white">
                    {{
                        portal === 'admin'
                            ? 'Stewarding the collection with precision and care.'
                            : 'A quiet, organized space for every reader and scholar.'
                    }}
                </h2>

                <p class="text-sm leading-relaxed text-[#D8F3DC]/85">
                    {{
                        portal === 'admin'
                            ? 'Sign in with your administrator credentials to oversee catalog operations, member access, and library governance.'
                            : 'Sign in with your personal Libra Desk username and access code to enter your library workspace.'
                    }}
                </p>
            </div>

            <div class="relative z-10 flex items-center justify-between border-t border-white/15 pt-6 text-xs text-[#D8F3DC]/75">
                <div class="flex items-center gap-2">
                    <BookMarked class="h-4 w-4 text-[#D8F3DC]" />
                    <span>Libra Desk Library Management System</span>
                </div>
                <span>Academic Edition</span>
            </div>
        </aside>

        <!-- Right Authentication Panel -->
        <main class="flex flex-1 flex-col justify-center px-5 py-8 sm:px-8 lg:px-14">
            <div class="mx-auto w-full max-w-md">
                <!-- Main Form Card -->
                <div
                    class="rounded-2xl border border-stone-200/80 bg-white p-7 sm:p-9 shadow-[0_10px_35px_-12px_rgba(27,67,50,0.12)]"
                >
                    <div class="mb-6 pb-5 border-b border-stone-100">
                        <LibraLogo variant="dark" compact />
                    </div>

                    <slot />
                </div>

                <p class="mt-6 text-center text-xs text-gray-500">
                    Libra Desk &middot; Your Gateway to Knowledge.
                </p>
            </div>
        </main>
    </div>
</template>
