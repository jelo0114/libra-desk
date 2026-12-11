<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useAdminPrototype } from '@/Stores/borrowerPrototypeStore';
import { Search } from 'lucide-vue-next';

defineProps({ prototypeMode: { type: Boolean, default: false } });

const { state } = useAdminPrototype();
const search = ref('');
const moduleFilter = ref('All');

const modules = computed(() => ['All', ...new Set(state.activityLogs.map((l) => l.module))]);

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    return state.activityLogs.filter((l) => {
        const matchQ = !q || l.description.toLowerCase().includes(q) || l.action.toLowerCase().includes(q) || l.id.toLowerCase().includes(q);
        const matchM = moduleFilter.value === 'All' || l.module === moduleFilter.value;
        return matchQ && matchM;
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
                <select v-model="moduleFilter" class="rounded-xl border border-stone-200 px-3 py-2 text-sm">
                    <option v-for="m in modules" :key="m" :value="m">{{ m === 'All' ? 'All Modules' : m }}</option>
                </select>
            </div>

            <EmptyState v-if="filtered.length === 0" title="No activity logs found" />

            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Activity ID</th>
                            <th class="px-4 py-3">User</th>
                            <th class="px-4 py-3">Module</th>
                            <th class="px-4 py-3">Action</th>
                            <th class="px-4 py-3">Description</th>
                            <th class="px-4 py-3">Date & Time</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="log in filtered" :key="log.id">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-[#1B4332]">{{ log.id }}</td>
                            <td class="px-4 py-3 text-xs">{{ log.user }} ({{ log.role }})</td>
                            <td class="px-4 py-3 text-xs">{{ log.module }}</td>
                            <td class="px-4 py-3 text-xs font-semibold">{{ log.action }}</td>
                            <td class="px-4 py-3 text-xs text-gray-600">{{ log.description }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ log.timestamp }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AdminLayout>
</template>
