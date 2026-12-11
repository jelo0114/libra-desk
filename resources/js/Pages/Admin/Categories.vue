<script setup>
import { computed, reactive, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useAdminPrototype } from '@/Stores/borrowerPrototypeStore';
import { Plus, Search, X } from 'lucide-vue-next';

defineProps({ prototypeMode: { type: Boolean, default: false } });

const { state, addCategory, updateCategory, deleteCategory } = useAdminPrototype();
const search = ref('');
const statusFilter = ref('All');
const formOpen = ref(false);
const editing = ref(null);
const deleteTarget = ref(null);
const viewTarget = ref(null);

const form = reactive({ name: '', description: '', status: 'Active' });

const filtered = computed(() =>
    state.categoryRecords.filter((c) => {
        const q = search.value.trim().toLowerCase();
        const matchQ = !q || c.name.toLowerCase().includes(q) || c.id.toLowerCase().includes(q);
        const matchS = statusFilter.value === 'All' || c.status === statusFilter.value;
        return matchQ && matchS;
    })
);

const bookCount = (name) => state.books.filter((b) => b.category === name).length;

const openAdd = () => {
    editing.value = null;
    Object.assign(form, { name: '', description: '', status: 'Active' });
    formOpen.value = true;
};

const openEdit = (cat) => {
    editing.value = cat;
    Object.assign(form, { name: cat.name, description: cat.description, status: cat.status });
    formOpen.value = true;
};

const save = () => {
    if (!form.name.trim()) return;
    if (editing.value) updateCategory(editing.value.id, { ...form });
    else addCategory({ ...form });
    formOpen.value = false;
};
</script>

<template>
    <Head title="Category Management" />

    <AdminLayout title="Categories" :prototype-mode="prototypeMode">
        <div class="space-y-5">
            <div class="flex flex-col sm:flex-row justify-between gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs">
                <div class="flex flex-1 gap-2.5">
                    <div class="relative flex-1">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                        <input v-model="search" type="text" placeholder="Search categories..." class="w-full rounded-xl border border-stone-200 pl-9 pr-3 py-2 text-sm" />
                    </div>
                    <select v-model="statusFilter" class="rounded-xl border border-stone-200 px-3 py-2 text-sm">
                        <option value="All">All Statuses</option>
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
                <button type="button" @click="openAdd" class="inline-flex items-center gap-1.5 rounded-xl bg-[#1B4332] px-4 py-2 text-xs font-semibold text-white">
                    <Plus class="h-4 w-4" /> Add Category
                </button>
            </div>

            <EmptyState v-if="filtered.length === 0" title="No categories found" />

            <div v-else class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">ID</th>
                            <th class="px-4 py-3">Category Name</th>
                            <th class="px-4 py-3">Description</th>
                            <th class="px-4 py-3">Books</th>
                            <th class="px-4 py-3">Created</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="cat in filtered" :key="cat.id">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-[#1B4332]">{{ cat.id }}</td>
                            <td class="px-4 py-3 font-medium">{{ cat.name }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ cat.description }}</td>
                            <td class="px-4 py-3 text-xs font-semibold">{{ bookCount(cat.name) }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ cat.createdAt }}</td>
                            <td class="px-4 py-3"><StatusBadge :status="cat.status" /></td>
                            <td class="px-4 py-3 text-right space-x-1.5">
                                <button type="button" @click="viewTarget = cat" class="rounded-lg border border-stone-200 px-2 py-1 text-xs font-semibold">View</button>
                                <button type="button" @click="openEdit(cat)" class="rounded-lg border border-stone-200 px-2 py-1 text-xs font-semibold text-[#1B4332]">Edit</button>
                                <button type="button" @click="deleteTarget = cat" class="rounded-lg bg-red-50 px-2 py-1 text-xs font-semibold text-red-700">Delete</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-if="formOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-serif text-lg font-semibold">{{ editing ? 'Edit Category' : 'Add Category' }}</h3>
                    <button type="button" @click="formOpen = false"><X class="h-4 w-4 text-gray-400" /></button>
                </div>
                <div><label class="block text-xs font-medium mb-1">Category Name</label><input v-model="form.name" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm" /></div>
                <div><label class="block text-xs font-medium mb-1">Description</label><textarea v-model="form.description" rows="2" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm" /></div>
                <div>
                    <label class="block text-xs font-medium mb-1">Status</label>
                    <select v-model="form.status" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="formOpen = false" class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-semibold">Cancel</button>
                    <button type="button" @click="save" class="rounded-xl bg-[#1B4332] px-4 py-2 text-xs font-semibold text-white">Save</button>
                </div>
            </div>
        </div>

        <ConfirmModal :open="!!viewTarget" :title="viewTarget?.name || ''" :message="`${viewTarget?.description || ''} (${bookCount(viewTarget?.name)} book titles)`" confirm-label="Close" @close="viewTarget = null" @confirm="viewTarget = null" />
        <ConfirmModal :open="!!deleteTarget" title="Delete Category" :message="`Delete category '${deleteTarget?.name}'?`" confirm-label="Delete" danger @close="deleteTarget = null" @confirm="deleteCategory(deleteTarget.id); deleteTarget = null" />
    </AdminLayout>
</template>
