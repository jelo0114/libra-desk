<script setup>
import { computed, reactive, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import SummaryCard from '@/Components/Borrower/SummaryCard.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import { formatPeso, useAdminPrototype } from '@/Stores/borrowerPrototypeStore';
import { AlertTriangle, Search, UserCheck, Users, UserX, X } from 'lucide-vue-next';

defineProps({ prototypeMode: { type: Boolean, default: false } });

const { state, allComputedBorrowings, updateBorrower, toggleBorrowerStatus } = useAdminPrototype();

const search = ref('');
const statusFilter = ref('All');
const viewBorrower = ref(null);
const editBorrower = ref(null);
const editForm = reactive({ name: '', email: '', contactNumber: '', address: '' });

const activeCountFor = (id) => state.activeBorrowings.filter((b) => b.borrowerId === id).length;
const finesFor = (id) =>
    state.fines.filter((f) => f.borrowerId === id && f.paymentStatus === 'Unpaid').reduce((s, f) => s + Number(f.fineAmount), 0);

const summary = computed(() => ({
    total: state.borrowers.length,
    active: state.borrowers.filter((b) => b.status === 'Active').length,
    inactive: state.borrowers.filter((b) => b.status === 'Inactive').length,
    overdue: new Set(allComputedBorrowings.value.filter((b) => b.status === 'Overdue').map((b) => b.borrowerId)).size,
}));

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    return state.borrowers.filter((b) => {
        const matchQ = !q || b.name.toLowerCase().includes(q) || b.email.toLowerCase().includes(q) || b.id.toLowerCase().includes(q);
        const matchS = statusFilter.value === 'All' || b.status === statusFilter.value;
        return matchQ && matchS;
    });
});

const openEdit = (b) => {
    editBorrower.value = b;
    Object.assign(editForm, { name: b.name, email: b.email, contactNumber: b.contactNumber, address: b.address });
};

const saveEdit = () => {
    updateBorrower(editBorrower.value.id, { ...editForm });
    editBorrower.value = null;
};
</script>

<template>
    <Head title="Borrower Management" />

    <AdminLayout title="Borrowers" :prototype-mode="prototypeMode">
        <div class="space-y-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <SummaryCard label="Total Borrowers" :value="summary.total"><template #icon><Users class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Active Borrowers" :value="summary.active"><template #icon><UserCheck class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Inactive Borrowers" :value="summary.inactive"><template #icon><UserX class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="With Overdue Books" :value="summary.overdue" :tone="summary.overdue > 0 ? 'danger' : 'default'"><template #icon><AlertTriangle class="h-4 w-4" /></template></SummaryCard>
            </div>

            <div class="flex flex-col sm:flex-row gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input v-model="search" type="text" placeholder="Search borrower ID, name, email..." class="w-full rounded-xl border border-stone-200 pl-9 pr-3 py-2 text-sm" />
                </div>
                <select v-model="statusFilter" class="rounded-xl border border-stone-200 px-3 py-2 text-sm">
                    <option value="All">All Statuses</option>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                </select>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Borrower ID</th>
                            <th class="px-4 py-3">Full Name</th>
                            <th class="px-4 py-3">Contact</th>
                            <th class="px-4 py-3">Registered</th>
                            <th class="px-4 py-3">Active</th>
                            <th class="px-4 py-3">Fines</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="b in filtered" :key="b.id">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-[#1B4332]">{{ b.id }}</td>
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ b.name }}</p>
                                <p class="text-xs text-gray-500">{{ b.email }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ b.contactNumber }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ b.registrationDate }}</td>
                            <td class="px-4 py-3 text-xs font-semibold">{{ activeCountFor(b.id) }}</td>
                            <td class="px-4 py-3 text-xs font-semibold">{{ formatPeso(finesFor(b.id)) }}</td>
                            <td class="px-4 py-3"><StatusBadge :status="b.status" /></td>
                            <td class="px-4 py-3 text-right space-x-1.5">
                                <button type="button" @click="viewBorrower = b" class="rounded-lg border border-stone-200 px-2 py-1 text-xs font-semibold">View</button>
                                <button type="button" @click="openEdit(b)" class="rounded-lg border border-stone-200 px-2 py-1 text-xs font-semibold text-[#1B4332]">Edit</button>
                                <button type="button" @click="toggleBorrowerStatus(b.id)" class="rounded-lg bg-[#F8F5EE] px-2 py-1 text-xs font-semibold text-[#1B4332]">
                                    {{ b.status === 'Active' ? 'Deactivate' : 'Activate' }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <ConfirmModal
            :open="!!viewBorrower"
            :title="viewBorrower?.name || ''"
            :message="`ID: ${viewBorrower?.id} | Email: ${viewBorrower?.email} | Active Borrowings: ${activeCountFor(viewBorrower?.id)} | Unpaid Fines: ${formatPeso(finesFor(viewBorrower?.id))}`"
            confirm-label="Close"
            @close="viewBorrower = null"
            @confirm="viewBorrower = null"
        />

        <div v-if="editBorrower" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="font-serif text-lg font-semibold">Edit Borrower</h3>
                    <button type="button" @click="editBorrower = null"><X class="h-4 w-4 text-gray-400" /></button>
                </div>
                <div><label class="block text-xs font-medium mb-1">Full Name</label><input v-model="editForm.name" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm" /></div>
                <div><label class="block text-xs font-medium mb-1">Email</label><input v-model="editForm.email" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm" /></div>
                <div><label class="block text-xs font-medium mb-1">Contact Number</label><input v-model="editForm.contactNumber" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm" /></div>
                <div><label class="block text-xs font-medium mb-1">Address</label><input v-model="editForm.address" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm" /></div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editBorrower = null" class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-semibold">Cancel</button>
                    <button type="button" @click="saveEdit" class="rounded-xl bg-[#1B4332] px-4 py-2 text-xs font-semibold text-white">Save</button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
