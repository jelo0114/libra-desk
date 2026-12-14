<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { Search } from 'lucide-vue-next';

const props = defineProps({
    prototypeMode: { type: Boolean, default: false },
    logs: { type: Array, default: () => [] },
});

const search = ref('');
const actionFilter = ref('All');
const dateFilter = ref('');

const actions = computed(() => ['All', ...new Set(props.logs.map((l) => l.action))]);

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.logs.filter((l) => {
        const matchQ =
            !q ||
            l.description.toLowerCase().includes(q) ||
            l.action.toLowerCase().includes(q) ||
            l.user.toLowerCase().includes(q) ||
            l.id.toLowerCase().includes(q);
        const matchA = actionFilter.value === 'All' || l.action === actionFilter.value;
        const matchD = !dateFilter.value || l.date === dateFilter.value;
        return matchQ && matchA && matchD;
    });
});
</script>

<template>
    <Head title="Activity Logs" />

    <AdminLayout title="Activity Logs" :prototype-mode="prototypeMode">
        <div class="space-y-5">
            <div class="flex flex-col sm:flex-row gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input v-model="search" type="text" placeholder="Search activity logs..." class="w-full rounded-xl border border-stone-200 pl-9 pr-3 py-2 text-sm" />
                </div>
                <select v-model="actionFilter" class="rounded-xl border border-stone-200 px-3 py-2 text-sm">
                    <option v-for="a in actions" :key="a" :value="a">{{ a === 'All' ? 'All Actions' : a }}</option>
                </select>
                <input v-model="dateFilter" type="date" class="rounded-xl border border-stone-200 px-3 py-2 text-sm" />
            </div>

            <EmptyState v-if="filtered.length === 0" title="No activity logs found" />

            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Activity ID</th>
                            <th class="px-4 py-3">User</th>
                            <th class="px-4 py-3">Action</th>
                            <th class="px-4 py-3">Description</th>
                            <th class="px-4 py-3">Setting Category</th>
                            <th class="px-4 py-3">Previous / New Value</th>
                            <th class="px-4 py-3">Date (PHT)</th>
                            <th class="px-4 py-3">Time (PHT)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="log in filtered" :key="log.id">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-[#1B4332]">{{ log.id }}</td>
                            <td class="px-4 py-3 text-xs">{{ log.user }} ({{ log.role }})</td>
                            <td class="px-4 py-3 text-xs font-semibold">{{ log.action }}</td>
                            <td class="px-4 py-3 text-xs text-gray-600">{{ log.description }}</td>
                            <td class="px-4 py-3 text-xs text-gray-600">{{ log.category }}</td>
                            <td class="max-w-80 px-4 py-3 text-xs text-gray-600 break-all">{{ log.changes }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500 whitespace-nowrap">{{ log.formattedDate }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500 whitespace-nowrap">{{ log.time }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AdminLayout>
</template>
