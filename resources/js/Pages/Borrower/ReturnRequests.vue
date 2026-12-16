<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useInertiaPolling } from '@/Composables/useInertiaPolling';
import { AlertCircle, BookOpen, CalendarDays, CheckCircle2, Clock3, FileText, Search, X } from 'lucide-vue-next';

const props = defineProps({ returnRequests: { type: Array, default: () => [] } });
const search = ref('');
const statusFilter = ref('All');
const detailItem = ref(null);
const previewImage = ref(null);
const formatPeso = (amount) => `₱${Number(amount || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

const filteredRequests = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.returnRequests.filter((item) => {
        const matchesSearch = !query
            || item.returnId.toLowerCase().includes(query)
            || item.bookTitle.toLowerCase().includes(query);
        const matchesStatus = statusFilter.value === 'All' || item.status === statusFilter.value;

        return matchesSearch && matchesStatus;
    });
});

useInertiaPolling(['returnRequests']);
</script>

<template>
    <Head title="Return Requests" />
    <BorrowerLayout title="Return Requests">
        <div class="space-y-5">
            <div class="flex flex-col gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs sm:flex-row">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input v-model="search" type="search" placeholder="Search return ID or book title..." class="w-full rounded-xl border border-stone-200 py-2 pl-10 pr-4 text-sm" />
                </div>
                <select v-model="statusFilter" aria-label="Filter by return status" class="rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm">
                    <option value="All">All Statuses</option>
                    <option v-for="status in ['Pending', 'Approved', 'Confirmed', 'Rejected']" :key="status" :value="status">{{ status }}</option>
                </select>
            </div>

            <EmptyState v-if="filteredRequests.length === 0" title="No return requests submitted" description="Return requests you submit from My Borrowings will appear here." />
            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full min-w-[750px] text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr><th class="px-5 py-3.5">Return Request</th><th class="px-5 py-3.5">Book Title</th><th class="px-5 py-3.5">Request Date</th><th class="px-5 py-3.5">Status</th><th class="px-5 py-3.5 text-right">Action</th></tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="item in filteredRequests" :key="item.id" class="hover:bg-[#F8F5EE]/40">
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-[#1B4332]">{{ item.returnId }}</td>
                            <td class="px-5 py-3.5 font-medium text-[#1F2937]">{{ item.bookTitle }}</td>
                            <td class="px-5 py-3.5 text-xs text-gray-500">{{ item.requestDate }}</td>
                            <td class="px-5 py-3.5"><StatusBadge :status="item.status" /></td>
                            <td class="px-5 py-3.5 text-right">
                                <button type="button" @click="detailItem = item" class="rounded-lg border border-stone-200 px-2.5 py-1 text-xs font-semibold hover:bg-stone-50">View Details</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="detailItem" class="fixed inset-0 z-[60] flex items-center justify-center bg-[#0F172A]/55 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="return-detail-title" @click.self="detailItem = null">
                <article class="max-h-[92vh] w-full max-w-2xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                    <header class="flex items-start justify-between gap-4 bg-[#0F172A] px-5 py-4 text-white sm:px-6">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-blue-200">Return request · {{ detailItem.returnId }}</p>
                            <h2 id="return-detail-title" class="mt-1 font-serif text-xl font-semibold">Request details</h2>
                            <p class="mt-1 text-xs text-slate-300">Review the return status and inspection information.</p>
                        </div>
                        <button type="button" @click="detailItem = null" class="rounded-lg p-2 text-slate-300 transition hover:bg-white/10 hover:text-white" aria-label="Close return details">
                            <X class="h-5 w-5" />
                        </button>
                    </header>

                    <div class="max-h-[calc(92vh-80px)] space-y-5 overflow-y-auto p-5 sm:p-6">
                        <section class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:flex-row sm:items-center">
                            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-[#2563EB]">
                                <BookOpen class="h-7 w-7" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <h3 class="font-serif text-lg font-semibold text-[#0F172A]">{{ detailItem.bookTitle }}</h3>
                                <p class="mt-0.5 text-sm text-slate-500">{{ detailItem.bookAuthor || 'Author not listed' }}</p>
                                <p class="mt-2 text-xs font-medium text-slate-500">Borrowing transaction {{ detailItem.transactionId }}</p>
                            </div>
                            <StatusBadge :status="detailItem.status" />
                        </section>

                        <section>
                            <h3 class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-500">Request timeline</h3>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="flex items-start gap-3 rounded-xl border border-slate-200 p-3">
                                    <CalendarDays class="mt-0.5 h-4 w-4 shrink-0 text-[#2563EB]" />
                                    <div><p class="text-[11px] text-slate-500">Submitted</p><p class="mt-0.5 text-sm font-semibold text-[#0F172A]">{{ detailItem.requestDate || '—' }}</p></div>
                                </div>
                                <div class="flex items-start gap-3 rounded-xl border border-slate-200 p-3">
                                    <Clock3 class="mt-0.5 h-4 w-4 shrink-0 text-[#2563EB]" />
                                    <div><p class="text-[11px] text-slate-500">Processed</p><p class="mt-0.5 text-sm font-semibold text-[#0F172A]">{{ detailItem.processedAt || 'Awaiting review' }}</p></div>
                                </div>
                                <div class="rounded-xl border border-slate-200 p-3"><p class="text-[11px] text-slate-500">Borrowed on</p><p class="mt-0.5 text-sm font-semibold text-[#0F172A]">{{ detailItem.borrowedDate || '—' }}</p></div>
                                <div class="rounded-xl border border-slate-200 p-3"><p class="text-[11px] text-slate-500">Due date</p><p class="mt-0.5 text-sm font-semibold text-[#0F172A]">{{ detailItem.dueDate || '—' }}</p></div>
                            </div>
                        </section>

                        <section v-if="detailItem.bookCondition || detailItem.conditionNotes" class="rounded-2xl border border-slate-200 p-4">
                            <div class="flex items-center gap-2">
                                <CheckCircle2 class="h-4 w-4 text-[#2563EB]" />
                                <h3 class="text-sm font-semibold text-[#0F172A]">Return inspection</h3>
                            </div>
                            <p v-if="detailItem.bookCondition" class="mt-3 text-sm text-slate-700"><span class="font-medium">Condition:</span> {{ detailItem.bookCondition }}</p>
                            <p v-if="detailItem.conditionNotes" class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ detailItem.conditionNotes }}</p>
                            <p v-else-if="!detailItem.bookCondition" class="mt-3 text-sm text-slate-500">Inspection details will appear after the return is processed.</p>
                        </section>

                        <section v-if="detailItem.notes" class="rounded-2xl border border-slate-200 p-4">
                            <div class="flex items-center gap-2">
                                <FileText class="h-4 w-4 text-[#2563EB]" />
                                <h3 class="text-sm font-semibold text-[#0F172A]">Notes</h3>
                            </div>
                            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ detailItem.notes }}</p>
                        </section>

                        <section v-if="detailItem.evidenceImages?.length" class="rounded-2xl border border-slate-200 p-4">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Admin inspection images</h3>
                            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                <button v-for="image in detailItem.evidenceImages" :key="image.id" type="button" @click="previewImage = image" class="overflow-hidden rounded-xl border border-slate-200 text-left">
                                    <img :src="image.url" alt="Administrator-added book condition evidence" class="h-28 w-full object-cover" />
                                    <span class="block truncate px-2 py-1 text-[10px] font-medium text-[#1B4332]">Added by {{ image.uploadedByName || 'library staff' }}</span>
                                </button>
                            </div>
                        </section>

                        <section v-if="Number(detailItem.overdueFee) > 0 || Number(detailItem.damageFee) > 0" class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4">
                            <div class="flex items-center gap-2">
                                <AlertCircle class="h-4 w-4 text-amber-700" />
                                <h3 class="text-sm font-semibold text-amber-900">Assessed fees</h3>
                            </div>
                            <div class="mt-3 space-y-2 text-sm">
                                <div v-if="Number(detailItem.overdueFee) > 0" class="flex justify-between gap-4 text-amber-900"><span>Overdue fee</span><span class="font-semibold">{{ formatPeso(detailItem.overdueFee) }}</span></div>
                                <div v-if="Number(detailItem.damageFee) > 0" class="flex justify-between gap-4 text-amber-900"><span>Condition fee</span><span class="font-semibold">{{ formatPeso(detailItem.damageFee) }}</span></div>
                                <div class="flex justify-between gap-4 border-t border-amber-200 pt-2 font-semibold text-amber-950"><span>Total</span><span>{{ formatPeso(Number(detailItem.overdueFee || 0) + Number(detailItem.damageFee || 0)) }}</span></div>
                            </div>
                        </section>

                        <footer class="flex justify-end border-t border-slate-100 pt-4">
                            <button type="button" @click="detailItem = null" class="rounded-xl bg-[#2563EB] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700">Close details</button>
                        </footer>
                    </div>
                </article>
            </div>
        </Transition>
        <div v-if="previewImage" class="fixed inset-0 z-[70] flex items-center justify-center bg-black/80 p-4" role="dialog" aria-modal="true" aria-label="Condition image preview" @click.self="previewImage = null">
            <button type="button" @click="previewImage = null" class="absolute right-4 top-4 rounded-full bg-white/10 p-2 text-white hover:bg-white/20" aria-label="Close image preview">
                <X class="h-6 w-6" />
            </button>
            <img :src="previewImage.url" alt="Full-size book condition evidence" class="max-h-[90vh] max-w-full rounded-xl object-contain shadow-2xl" />
        </div>
    </BorrowerLayout>
</template>
