<script setup>
import { computed, reactive, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import SummaryCard from '@/Components/Borrower/SummaryCard.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import PaginationBar from '@/Components/Admin/PaginationBar.vue';
import { useAdminPrototype } from '@/Stores/borrowerPrototypeStore';
import { BookCheck, BookCopy, BookOpen, LayoutGrid, List, Plus, Search, X } from 'lucide-vue-next';

defineProps({ prototypeMode: { type: Boolean, default: false } });

const { state, addBook, updateBook, deleteBook } = useAdminPrototype();

const search = ref('');
const categoryFilter = ref('All');
const availabilityFilter = ref('All');
const sortBy = ref('title');
const viewMode = ref('list');
const pageNum = ref(1);
const perPage = 5;

const formOpen = ref(false);
const editingBook = ref(null);
const viewBook = ref(null);
const deleteTarget = ref(null);
const formError = ref('');

const form = reactive({
    isbn: '',
    title: '',
    author: '',
    category: 'Computer Science',
    publisher: '',
    publishedYear: 2024,
    edition: '1st',
    language: 'English',
    description: '',
    totalCopies: 1,
    shelfLocation: '',
    status: 'Available',
    coverImage: null,
});

const summary = computed(() => {
    const totalCopies = state.books.reduce((s, b) => s + b.totalCopies, 0);
    const availableCopies = state.books.reduce((s, b) => s + b.availableCopies, 0);
    return {
        titles: state.books.length,
        totalCopies,
        availableCopies,
        borrowedCopies: totalCopies - availableCopies,
        unavailable: state.books.filter((b) => b.availableCopies === 0).length,
    };
});

const filteredBooks = computed(() => {
    const q = search.value.trim().toLowerCase();
    return state.books
        .filter((b) => {
            const matchQ = !q || b.title.toLowerCase().includes(q) || b.author.toLowerCase().includes(q) || b.isbn.toLowerCase().includes(q);
            const matchCat = categoryFilter.value === 'All' || b.category === categoryFilter.value;
            const matchAvail =
                availabilityFilter.value === 'All' ||
                (availabilityFilter.value === 'Available' && b.availableCopies > 0) ||
                (availabilityFilter.value === 'Unavailable' && b.availableCopies === 0);
            return matchQ && matchCat && matchAvail;
        })
        .sort((a, b) => (sortBy.value === 'author' ? a.author.localeCompare(b.author) : a.title.localeCompare(b.title)));
});

const totalPages = computed(() => Math.max(1, Math.ceil(filteredBooks.value.length / perPage)));
const paginatedBooks = computed(() => {
    const start = (pageNum.value - 1) * perPage;
    return filteredBooks.value.slice(start, start + perPage);
});

const openAdd = () => {
    editingBook.value = null;
    formError.value = '';
    Object.assign(form, {
        isbn: '',
        title: '',
        author: '',
        category: state.categories[0] || 'Computer Science',
        publisher: '',
        publishedYear: 2024,
        edition: '1st',
        language: 'English',
        description: '',
        totalCopies: 1,
        shelfLocation: '',
        status: 'Available',
        coverImage: null,
    });
    formOpen.value = true;
};

const openEdit = (book) => {
    editingBook.value = book;
    formError.value = '';
    Object.assign(form, { ...book });
    formOpen.value = true;
};

const handleCoverUpload = (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    form.coverImage = URL.createObjectURL(file);
};

const saveBook = () => {
    if (!form.isbn.trim() || !form.title.trim() || !form.author.trim()) {
        formError.value = 'ISBN, Book Title, and Author are required.';
        return;
    }
    if (Number(form.totalCopies) < 0) {
        formError.value = 'Total quantity cannot be negative.';
        return;
    }
    const duplicateIsbn = state.books.some(
        (b) => b.isbn.toLowerCase() === form.isbn.trim().toLowerCase() && b.id !== editingBook.value?.id
    );
    if (duplicateIsbn) {
        formError.value = 'ISBN must be unique.';
        return;
    }
    if (editingBook.value) {
        updateBook(editingBook.value.id, { ...form });
    } else {
        addBook({ ...form });
    }
    formOpen.value = false;
};
</script>

<template>
    <Head title="Book Management" />

    <AdminLayout title="Books" :prototype-mode="prototypeMode">
        <div class="space-y-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <SummaryCard label="Total Titles" :value="summary.titles"><template #icon><BookOpen class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Total Copies" :value="summary.totalCopies"><template #icon><BookCopy class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Available Copies" :value="summary.availableCopies"><template #icon><BookCheck class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Borrowed Copies" :value="summary.borrowedCopies"><template #icon><BookCopy class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Unavailable Books" :value="summary.unavailable" :tone="summary.unavailable > 0 ? 'warning' : 'default'"><template #icon><BookOpen class="h-4 w-4" /></template></SummaryCard>
            </div>

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs">
                <div class="flex flex-1 flex-wrap items-center gap-2.5">
                    <div class="relative flex-1 min-w-48">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                        <input v-model="search" type="text" placeholder="Search title, author, ISBN..." class="w-full rounded-xl border border-stone-200 pl-9 pr-3 py-2 text-sm focus:border-[#40916C] focus:outline-none" />
                    </div>
                    <select v-model="categoryFilter" class="rounded-xl border border-stone-200 px-3 py-2 text-sm">
                        <option value="All">All Categories</option>
                        <option v-for="c in state.categories" :key="c" :value="c">{{ c }}</option>
                    </select>
                    <select v-model="availabilityFilter" class="rounded-xl border border-stone-200 px-3 py-2 text-sm">
                        <option value="All">All Status</option>
                        <option value="Available">Available</option>
                        <option value="Unavailable">Unavailable</option>
                    </select>
                    <select v-model="sortBy" class="rounded-xl border border-stone-200 px-3 py-2 text-sm">
                        <option value="title">Sort: Title</option>
                        <option value="author">Sort: Author</option>
                    </select>
                    <button type="button" @click="viewMode = viewMode === 'list' ? 'grid' : 'list'" class="rounded-xl border border-stone-200 p-2 text-[#1B4332]">
                        <LayoutGrid v-if="viewMode === 'list'" class="h-4 w-4" />
                        <List v-else class="h-4 w-4" />
                    </button>
                </div>

                <button type="button" @click="openAdd" class="inline-flex items-center gap-1.5 rounded-xl bg-[#1B4332] px-4 py-2 text-xs font-semibold text-white hover:bg-[#40916C]">
                    <Plus class="h-4 w-4" /> Add Book
                </button>
            </div>

            <EmptyState v-if="paginatedBooks.length === 0" title="No books found" />

            <div v-else-if="viewMode === 'list'" class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">ID</th>
                            <th class="px-4 py-3">ISBN</th>
                            <th class="px-4 py-3">Title & Author</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3">Qty (Avail/Total)</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="book in paginatedBooks" :key="book.id" class="hover:bg-[#F8F5EE]/40">
                            <td class="px-4 py-3 font-mono text-xs">#{{ book.id }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ book.isbn }}</td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-[#1F2937]">{{ book.title }}</p>
                                <p class="text-xs text-gray-500">{{ book.author }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ book.category }}</td>
                            <td class="px-4 py-3 text-xs font-semibold">{{ book.availableCopies }} / {{ book.totalCopies }}</td>
                            <td class="px-4 py-3"><StatusBadge :status="book.availableCopies > 0 ? 'Available' : 'Unavailable'" /></td>
                            <td class="px-4 py-3 text-right space-x-1.5">
                                <button type="button" @click="viewBook = book" class="rounded-lg border border-stone-200 px-2 py-1 text-xs font-semibold">View</button>
                                <button type="button" @click="openEdit(book)" class="rounded-lg border border-stone-200 px-2 py-1 text-xs font-semibold text-[#1B4332]">Edit</button>
                                <button type="button" @click="deleteTarget = book" class="rounded-lg bg-red-50 px-2 py-1 text-xs font-semibold text-red-700">Delete</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div v-for="book in paginatedBooks" :key="book.id" class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3 class="font-serif text-base font-semibold">{{ book.title }}</h3>
                            <p class="text-xs text-gray-500">{{ book.author }}</p>
                        </div>
                        <StatusBadge :status="book.availableCopies > 0 ? 'Available' : 'Unavailable'" />
                    </div>
                    <p class="text-xs text-gray-600">ISBN: {{ book.isbn }} &middot; {{ book.availableCopies }}/{{ book.totalCopies }} available</p>
                    <div class="flex gap-2 pt-2 border-t border-stone-100">
                        <button type="button" @click="openEdit(book)" class="flex-1 rounded-lg border border-stone-200 py-1.5 text-xs font-semibold">Edit</button>
                        <button type="button" @click="deleteTarget = book" class="flex-1 rounded-lg bg-red-50 py-1.5 text-xs font-semibold text-red-700">Delete</button>
                    </div>
                </div>
            </div>

            <PaginationBar v-model:page="pageNum" :total-pages="totalPages" :total-items="filteredBooks.length" />
        </div>

        <!-- Add/Edit Book Modal -->
        <div v-if="formOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 overflow-y-auto">
            <div class="w-full max-w-2xl rounded-2xl bg-white p-6 shadow-xl my-8">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-serif text-lg font-semibold">{{ editingBook ? 'Edit Book' : 'Add New Book' }}</h3>
                    <button type="button" @click="formOpen = false"><X class="h-4 w-4 text-gray-400" /></button>
                </div>
                <p v-if="formError" class="mb-3 text-xs font-medium text-red-600">{{ formError }}</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div><label class="block font-medium mb-1">ISBN *</label><input v-model="form.isbn" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                    <div><label class="block font-medium mb-1">Book Title *</label><input v-model="form.title" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                    <div><label class="block font-medium mb-1">Author *</label><input v-model="form.author" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                    <div>
                        <label class="block font-medium mb-1">Category</label>
                        <select v-model="form.category" class="w-full rounded-xl border border-stone-200 px-3 py-2">
                            <option v-for="c in state.categories" :key="c" :value="c">{{ c }}</option>
                        </select>
                    </div>
                    <div><label class="block font-medium mb-1">Publisher</label><input v-model="form.publisher" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                    <div><label class="block font-medium mb-1">Publication Year</label><input v-model.number="form.publishedYear" type="number" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                    <div><label class="block font-medium mb-1">Edition</label><input v-model="form.edition" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                    <div><label class="block font-medium mb-1">Language</label><input v-model="form.language" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                    <div><label class="block font-medium mb-1">Total Quantity</label><input v-model.number="form.totalCopies" type="number" min="0" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                    <div><label class="block font-medium mb-1">Shelf Location</label><input v-model="form.shelfLocation" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                    <div class="sm:col-span-2">
                        <label class="block font-medium mb-1">Book Cover (Local Preview)</label>
                        <input type="file" accept="image/*" @change="handleCoverUpload" class="text-xs" />
                        <img v-if="form.coverImage" :src="form.coverImage" alt="Cover preview" class="mt-2 h-20 rounded-lg object-cover" />
                    </div>
                    <div class="sm:col-span-2"><label class="block font-medium mb-1">Description</label><textarea v-model="form.description" rows="2" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                </div>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" @click="formOpen = false" class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-semibold">Cancel</button>
                    <button type="button" @click="saveBook" class="rounded-xl bg-[#1B4332] px-4 py-2 text-xs font-semibold text-white">Save Book</button>
                </div>
            </div>
        </div>

        <ConfirmModal
            :open="!!viewBook"
            :title="viewBook?.title || ''"
            :message="`Author: ${viewBook?.author} | ISBN: ${viewBook?.isbn} | Shelf: ${viewBook?.shelfLocation || 'N/A'} | ${viewBook?.description || ''}`"
            confirm-label="Close"
            @close="viewBook = null"
            @confirm="viewBook = null"
        />

        <ConfirmModal
            :open="!!deleteTarget"
            title="Delete Book"
            :message="`Delete '${deleteTarget?.title}' from inventory?`"
            confirm-label="Delete"
            danger
            @close="deleteTarget = null"
            @confirm="deleteBook(deleteTarget.id); deleteTarget = null"
        />
    </AdminLayout>
</template>
