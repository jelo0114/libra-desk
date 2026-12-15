<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import { useInertiaPolling } from '@/Composables/useInertiaPolling';
import { useAdminPrototype } from '@/Stores/borrowerPrototypeStore';
import { Plus, Search, X } from 'lucide-vue-next';

const props = defineProps({
    prototypeMode: { type: Boolean, default: false },
    categories: { type: Array, default: () => [] },
});

const { state, addCategory, updateCategory, deleteCategory } = useAdminPrototype();
const page = usePage();
const search = ref('');
const statusFilter = ref('All');
const formOpen = ref(false);
const editing = ref(null);
const deleteTarget = ref(null);
const deleteError = ref('');
const formError = ref('');
const saveConfirmOpen = ref(false);
const viewTarget = ref(null);
const saveProcessing = ref(false);
const deleteProcessing = ref(false);

const form = reactive({ name: '', description: '', status: 'Active' });

useInertiaPolling(['categories'], { enabled: () => !props.prototypeMode });

const categoryRecords = computed(() => props.prototypeMode ? state.categoryRecords : props.categories);

const filtered = computed(() =>
    categoryRecords.value.filter((c) => {
        const q = search.value.trim().toLowerCase();
        const matchQ = !q || c.name.toLowerCase().includes(q) || String(c.id).toLowerCase().includes(q);
        const matchS = statusFilter.value === 'All' || c.status === statusFilter.value;
        return matchQ && matchS;
    })
);

const bookCount = (category) => props.prototypeMode
    ? state.books.filter((book) => book.category === category?.name).length
    : Number(category?.booksCount ?? 0);

const closeForm = () => {
    formOpen.value = false;
    saveConfirmOpen.value = false;
    formError.value = '';
};

const openAdd = () => {
    editing.value = null;
    formError.value = '';
    Object.assign(form, { name: '', description: '', status: 'Active' });
    formOpen.value = true;
};

const openEdit = (cat) => {
    editing.value = cat;
    formError.value = '';
    Object.assign(form, { name: cat.name, description: cat.description || '', status: cat.status });
    formOpen.value = true;
};

const saveToDatabase = (method, url) => {
    saveProcessing.value = true;
    formError.value = '';
    router[method](url, { ...form, name: form.name.trim() }, {
        preserveScroll: true,
        onSuccess: closeForm,
        onError: (errors) => {
            formError.value = errors.name || errors.description || errors.status || 'Unable to save this category.';
        },
        onFinish: () => {
            saveProcessing.value = false;
        },
    });
};

const save = () => {
    const name = form.name.trim();
    if (!name) {
        formError.value = 'Enter a category name.';
        return;
    }
    form.name = name;

    if (!props.prototypeMode) {
        if (editing.value) {
            saveConfirmOpen.value = true;
        } else {
            saveToDatabase('post', '/admin_dashboard/categories');
        }
        return;
    }

    if (state.categoryRecords.some((category) =>
        category.name.toLowerCase() === name.toLowerCase() && category.id !== editing.value?.id
    )) {
        formError.value = 'A category with this name already exists.';
        return;
    }

    if (editing.value) {
        saveConfirmOpen.value = true;
        return;
    }

    addCategory({ ...form });
    formOpen.value = false;
};

const confirmSave = () => {
    if (!editing.value) return;
    if (!props.prototypeMode) {
        saveToDatabase('put', `/admin_dashboard/categories/${editing.value.id}`);
        return;
    }
    updateCategory(editing.value.id, { ...form });
    saveConfirmOpen.value = false;
    formOpen.value = false;
};

const confirmDelete = () => {
    if (!deleteTarget.value) return;
    if (props.prototypeMode && bookCount(deleteTarget.value) > 0) {
        deleteError.value = 'This category has books assigned to it and cannot be deleted.';
        return;
    }

    if (props.prototypeMode) {
        deleteCategory(deleteTarget.value.id);
        deleteTarget.value = null;
        deleteError.value = '';
        return;
    }

    deleteProcessing.value = true;
    router.delete(`/admin_dashboard/categories/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deleteTarget.value = null;
            deleteError.value = '';
        },
        onError: (errors) => {
            deleteError.value = errors.category || 'Unable to delete this category.';
        },
        onFinish: () => {
            deleteProcessing.value = false;
        },
    });
};
</script>

<template>
    <Head title="Category Management" />

    <AdminLayout title="Categories" :prototype-mode="prototypeMode">
        <div class="space-y-5">
            <div v-if="page.props.flash?.status" role="status" class="rounded-xl border border-[#40916C]/30 bg-white px-4 py-3 text-sm font-medium text-[#1B4332]">
                {{ page.props.flash.status }}
            </div>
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

            <EmptyState v-if="filtered.length === 0" title="No categories found" description="Add a category to make it available in book forms and catalog filters." />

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
                            <td class="px-4 py-3 text-xs font-semibold">{{ bookCount(cat) }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ cat.createdAt }}</td>
                            <td class="px-4 py-3"><StatusBadge :status="cat.status" /></td>
                            <td class="px-4 py-3 text-right space-x-1.5">
                                <button type="button" @click="viewTarget = cat" class="rounded-lg border border-stone-200 px-2 py-1 text-xs font-semibold">View</button>
                                <button type="button" @click="openEdit(cat)" class="rounded-lg border border-stone-200 px-2 py-1 text-xs font-semibold text-[#1B4332]">Edit</button>
                                <button type="button" @click="deleteTarget = cat; deleteError = ''" class="rounded-lg bg-red-50 px-2 py-1 text-xs font-semibold text-red-700">Delete</button>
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
                    <button type="button" @click="closeForm"><X class="h-4 w-4 text-gray-400" /></button>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Category Name</label>
                    <input v-model="form.name" required maxlength="100" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm" />
                    <p v-if="formError" role="alert" class="mt-1 text-xs text-red-600">{{ formError }}</p>
                </div>
                <div><label class="block text-xs font-medium mb-1">Description</label><textarea v-model="form.description" rows="2" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm" /></div>
                <div>
                    <label class="block text-xs font-medium mb-1">Status</label>
                    <select v-model="form.status" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" :disabled="saveProcessing" @click="closeForm" class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-semibold disabled:opacity-50">Cancel</button>
                    <button type="button" :disabled="saveProcessing" @click="save" class="rounded-xl bg-[#1B4332] px-4 py-2 text-xs font-semibold text-white disabled:opacity-50">{{ saveProcessing ? 'Saving…' : 'Save' }}</button>
                </div>
            </div>
        </div>

        <ConfirmModal :open="!!viewTarget" :title="viewTarget?.name || ''" :message="`${viewTarget?.description || ''} (${bookCount(viewTarget)} book titles)`" confirm-label="Close" @close="viewTarget = null" @confirm="viewTarget = null" />
        <ConfirmModal
            :open="saveConfirmOpen"
            title="Save category changes?"
            :record-name="editing?.name"
            :description="`Save the updated name, description, and status for this category?`"
            confirm-label="Save Changes"
            variant="warning"
            @close="saveConfirmOpen = false"
            @confirm="confirmSave"
        />
        <ConfirmModal
            :open="!!deleteTarget"
            title="Delete Category?"
            :record-name="deleteTarget?.name"
            description="Categories with assigned books cannot be deleted."
            confirm-label="Delete Category"
            variant="destructive"
            :loading="deleteProcessing"
            :error="deleteError"
            @close="deleteTarget = null; deleteError = ''"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
