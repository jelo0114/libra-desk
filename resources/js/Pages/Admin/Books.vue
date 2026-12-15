<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import SummaryCard from '@/Components/Borrower/SummaryCard.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import EmptyState from '@/Components/Borrower/EmptyState.vue';
import PaginationBar from '@/Components/Admin/PaginationBar.vue';
import { useCategorySynchronization } from '@/Composables/useCategorySynchronization';
import {
    BookCheck,
    BookCopy,
    BookOpen,
    Eye,
    LayoutGrid,
    List,
    Pencil,
    Plus,
    RefreshCw,
    Search,
    Trash2,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    books: { type: Array, required: true },
    categories: { type: Array, required: true },
    summary: { type: Object, required: true },
    prototypeMode: { type: Boolean, default: false },
});

const page = usePage();
const { categories, error: categorySyncError, refreshing: categoriesRefreshing } = useCategorySynchronization({
    endpoint: '/admin_dashboard/categories/options',
    initialCategories: props.categories,
});
const search = ref('');
const categoryFilter = ref('All');
const availabilityFilter = ref('All');
const sortBy = ref('title');
const viewModeKey = 'libra-desk:admin-books-view-mode';
const viewMode = ref(
    typeof window !== 'undefined' && window.localStorage.getItem(viewModeKey) === 'list'
        ? 'list'
        : 'grid'
);
const pageNum = ref(1);
const perPage = 5;
const formOpen = ref(false);
const saveConfirmOpen = ref(false);
const saveProcessing = ref(false);
const editingBook = ref(null);
const formMode = ref('new');
const existingBook = ref(null);
const isbnGenerationLoading = ref(false);
const isbnGenerationError = ref('');
const isbnLookupLoading = ref(false);
const isbnLookupMessage = ref('');
const isbnLookupError = ref('');
let isbnGenerationRequest = 0;
let isbnLookupRequest = 0;
let isbnLookupTimer = null;
const viewBook = ref(null);
const deleteTarget = ref(null);
const deleteProcessing = ref(false);
const repairTarget = ref(null);
const repairProcessing = ref(false);
const formError = ref('');
const formErrors = ref({});
const deleteError = ref('');
const repairError = ref('');
const coverPreview = ref(null);
const coverFileInput = ref(null);

const form = reactive({
    book_code: '',
    book_mode: 'new',
    isbn: '',
    title: '',
    author: '',
    category_id: '',
    description: '',
    publication_year: '',
    total_copies: 1,
    replacement_cost: 0,
    cover_image: null,
});

const filteredBooks = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.books.map((book) => ({
        ...book,
        category: categoryNameById.value.get(String(book.categoryId)) ?? book.category,
    }))
        .filter((book) => {
            const matchesQuery = !query
                || book.title.toLowerCase().includes(query)
                || book.author.toLowerCase().includes(query)
                || (book.bookCode || '').toLowerCase().includes(query)
                || (book.isbn || '').toLowerCase().includes(query);
            const matchesCategory = categoryFilter.value === 'All'
                || String(book.categoryId) === String(categoryFilter.value);
            const matchesAvailability = availabilityFilter.value === 'All'
                || (availabilityFilter.value === 'Available' && book.availableCopies > 0)
                || (availabilityFilter.value === 'Unavailable' && book.availableCopies === 0);

            return matchesQuery && matchesCategory && matchesAvailability;
        })
        .sort((first, second) =>
            sortBy.value === 'author'
                ? first.author.localeCompare(second.author)
                : first.title.localeCompare(second.title)
        );
});

const totalPages = computed(() => Math.max(1, Math.ceil(filteredBooks.value.length / perPage)));
const paginatedBooks = computed(() => {
    const start = (pageNum.value - 1) * perPage;
    return filteredBooks.value.slice(start, start + perPage);
});

const categoryNameById = computed(() => new Map(
    categories.value.map((category) => [String(category.id), category.name]),
));

watch([search, categoryFilter, availabilityFilter, sortBy], () => {
    pageNum.value = 1;
});

watch(categories, (availableCategories) => {
    if (
        categoryFilter.value !== 'All'
        && !availableCategories.some((category) => String(category.id) === String(categoryFilter.value))
    ) {
        categoryFilter.value = 'All';
    }

    if (
        !editingBook.value
        && !availableCategories.some((category) => String(category.id) === String(form.category_id))
    ) {
        form.category_id = availableCategories[0]?.id ?? '';
    }
});

watch(viewMode, (mode) => {
    if (typeof window !== 'undefined') {
        window.localStorage.setItem(viewModeKey, mode);
    }
});

const resetForm = () => {
    Object.assign(form, {
        book_code: '',
        book_mode: 'new',
        isbn: '',
        title: '',
        author: '',
        category_id: categories.value[0]?.id ?? '',
        description: '',
        publication_year: '',
        total_copies: 1,
        replacement_cost: 0,
        cover_image: null,
    });
};

const closeForm = () => {
    saveConfirmOpen.value = false;
    isbnGenerationRequest += 1;
    isbnLookupRequest += 1;
    if (isbnLookupTimer !== null) {
        clearTimeout(isbnLookupTimer);
        isbnLookupTimer = null;
    }

    isbnGenerationLoading.value = false;
    isbnLookupLoading.value = false;
    if (coverPreview.value?.startsWith('blob:')) {
        URL.revokeObjectURL(coverPreview.value);
    }

    if (coverFileInput.value) {
        coverFileInput.value.value = '';
    }

    coverPreview.value = null;
    formOpen.value = false;
    formErrors.value = {};
    formError.value = '';
};

const generateBookCode = () => {
    const uuid = globalThis.crypto?.randomUUID?.()
        || Array.from({ length: 32 }, () => Math.floor(Math.random() * 16).toString(16)).join('');

    return `LD-BK-${uuid.replace(/-/g, '').toUpperCase()}`;
};

const generateNewIsbn = async () => {
    const requestId = ++isbnGenerationRequest;
    isbnGenerationError.value = '';
    form.isbn = '';
    isbnGenerationLoading.value = true;

    try {
        const response = await fetch('/admin_dashboard/books/isbn/generate', {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.message || 'Unable to generate an ISBN.');
        }

        if (requestId !== isbnGenerationRequest || !formOpen.value || formMode.value !== 'new') {
            return;
        }

        if (typeof result.isbn !== 'string' || !/^[0-9]{10,11}$/.test(result.isbn)) {
            throw new Error('The server returned an invalid ISBN. Please try again.');
        }

        form.isbn = result.isbn;
    } catch (error) {
        if (requestId === isbnGenerationRequest) {
            isbnGenerationError.value = error instanceof Error ? error.message : 'Unable to generate an ISBN.';
        }
    } finally {
        if (requestId === isbnGenerationRequest) {
            isbnGenerationLoading.value = false;
        }
    }
};

const openAdd = (mode = 'new') => {
    editingBook.value = null;
    formMode.value = mode;
    existingBook.value = null;
    formError.value = '';
    isbnGenerationError.value = '';
    isbnLookupMessage.value = '';
    isbnLookupError.value = '';
    closeForm();
    resetForm();
    form.book_mode = mode;
    form.book_code = generateBookCode();
    formOpen.value = true;
    if (mode === 'new') {
        void generateNewIsbn();
    }
};

const openEdit = (book) => {
    closeForm();
    editingBook.value = book;
    formMode.value = 'edit';
    existingBook.value = null;
    formError.value = '';
    isbnGenerationError.value = '';
    isbnLookupError.value = '';
    isbnLookupMessage.value = '';
    Object.assign(form, {
        book_code: book.bookCode,
        book_mode: 'edit',
        isbn: book.isbn || '',
        title: book.title,
        author: book.author,
        category_id: book.categoryId,
        description: book.description || '',
        publication_year: book.publicationYear || '',
        total_copies: book.totalCopies,
        replacement_cost: book.replacementCost,
        cover_image: null,
    });
    coverPreview.value = book.coverImageUrl;
    formOpen.value = true;
};

const handleIsbnInput = () => {
    isbnLookupRequest += 1;
    if (isbnLookupTimer !== null) {
        clearTimeout(isbnLookupTimer);
        isbnLookupTimer = null;
    }

    existingBook.value = null;
    isbnLookupLoading.value = false;
    isbnLookupMessage.value = '';
    isbnLookupError.value = '';
    if (formMode.value === 'existing') {
        form.book_code = generateBookCode();

        if (/^[0-9]{10,11}$/.test(form.isbn)) {
            const isbn = form.isbn;
            isbnLookupTimer = setTimeout(() => {
                if (form.isbn === isbn && formMode.value === 'existing') {
                    void lookupExistingIsbn();
                }
            }, 350);
        }
    }
};

const changeExistingIsbn = () => {
    existingBook.value = null;
    form.book_code = generateBookCode();
    form.isbn = '';
    form.title = '';
    form.author = '';
    form.category_id = categories.value[0]?.id || '';
    form.description = '';
    form.publication_year = '';
    form.total_copies = 1;
    form.replacement_cost = 0;
    form.cover_image = null;
    coverPreview.value = null;
    isbnLookupRequest += 1;
    if (isbnLookupTimer !== null) {
        clearTimeout(isbnLookupTimer);
        isbnLookupTimer = null;
    }
    isbnLookupLoading.value = false;
    isbnLookupMessage.value = '';
    isbnLookupError.value = '';
};

const lookupExistingIsbn = async () => {
    if (isbnLookupTimer !== null) {
        clearTimeout(isbnLookupTimer);
        isbnLookupTimer = null;
    }

    const requestId = ++isbnLookupRequest;
    const isbn = form.isbn;
    isbnLookupError.value = '';
    isbnLookupMessage.value = '';

    if (!/^[0-9]{10,11}$/.test(isbn)) {
        isbnLookupError.value = 'ISBN must contain 10 or 11 digits only.';
        return;
    }

    isbnLookupLoading.value = true;
    try {
        const response = await fetch(`/admin_dashboard/books/isbn?isbn=${encodeURIComponent(isbn)}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        const result = await response.json();

        if (requestId !== isbnLookupRequest || form.isbn !== isbn) {
            return;
        }

        if (!response.ok) {
            isbnLookupError.value = Object.values(result.errors || {}).flat()[0] || 'Unable to look up this ISBN.';
            return;
        }

        if (!result.exists) {
            existingBook.value = null;
            isbnLookupError.value = 'No book with this ISBN exists. Use Add Book to register a new title.';
            return;
        }

        existingBook.value = result.book;
        Object.assign(form, {
            book_code: result.book.bookCode,
            isbn: result.book.isbn,
            title: result.book.title,
            author: result.book.author,
            category_id: result.book.categoryId,
            description: result.book.description || '',
            publication_year: result.book.publicationYear || '',
            total_copies: 1,
            replacement_cost: result.book.replacementCost,
            cover_image: null,
        });
        coverPreview.value = result.book.coverImageUrl;
        isbnLookupMessage.value = 'Existing book found. Added copies will update its inventory without creating a duplicate.';
    } catch (error) {
        if (requestId === isbnLookupRequest) {
            isbnLookupError.value = error instanceof Error
                ? error.message
                : 'The ISBN lookup failed. Check your connection and try again.';
        }
    } finally {
        if (requestId === isbnLookupRequest) {
            isbnLookupLoading.value = false;
            isbnLookupTimer = null;
        }
    }
};

const handleCoverUpload = (event) => {
    const file = event.target.files?.[0] || null;

    if (coverPreview.value?.startsWith('blob:')) {
        URL.revokeObjectURL(coverPreview.value);
    }

    form.cover_image = file;
    coverPreview.value = file
        ? URL.createObjectURL(file)
        : (editingBook.value?.coverImageUrl || null);
};

const clearCoverUpload = () => {
    if (coverPreview.value?.startsWith('blob:')) {
        URL.revokeObjectURL(coverPreview.value);
    }

    if (coverFileInput.value) {
        coverFileInput.value.value = '';
    }

    form.cover_image = null;
    coverPreview.value = editingBook.value?.coverImageUrl || null;
};

const handleSaveError = (errors) => {
    formErrors.value = errors;
    formError.value = Object.values(errors)[0] || 'Unable to save this book.';
};

const validateBookForm = () => {
    const errors = {};
    const copies = Number(form.total_copies);
    const replacementCost = Number(form.replacement_cost);
    const publicationYear = form.publication_year === '' ? null : Number(form.publication_year);
    const allowedCoverTypes = ['image/jpeg', 'image/png', 'image/webp'];

    if (!existingBook.value && !form.title.trim()) errors.title = 'Enter a book title.';
    if (!existingBook.value && !form.author.trim()) errors.author = 'Enter an author name.';
    if (!form.category_id) errors.category_id = 'Select a category.';
    if (!/^[0-9]{10,11}$/.test(form.isbn)) errors.isbn = 'ISBN must contain 10 or 11 digits.';
    if (!Number.isInteger(copies) || copies < (editingBook.value ? 0 : 1)) {
        errors.total_copies = `Enter a whole number of at least ${editingBook.value ? 0 : 1}.`;
    }
    if (!Number.isFinite(replacementCost) || replacementCost < 0 || replacementCost > 99999999.99) {
        errors.replacement_cost = 'Enter a valid non-negative replacement cost.';
    }
    if (publicationYear !== null
        && (!Number.isInteger(publicationYear) || publicationYear < 1901 || publicationYear > 2155)) {
        errors.publication_year = 'Enter a valid publication year between 1901 and 2155.';
    }
    if (form.cover_image
        && (!allowedCoverTypes.includes(form.cover_image.type) || form.cover_image.size > 5 * 1024 * 1024)) {
        errors.cover_image = 'Choose a JPG, PNG, or WebP image no larger than 5 MB.';
    }
    if (formMode.value === 'existing' && !existingBook.value) {
        errors.isbn = 'Look up an existing book before adding copies.';
    }

    formErrors.value = errors;
    formError.value = Object.values(errors)[0] || '';

    return Object.keys(errors).length === 0;
};

const saveBook = () => {
    if (saveProcessing.value || !validateBookForm()) return;
    saveConfirmOpen.value = true;
};

const confirmSaveBook = () => {
    if (saveProcessing.value || !saveConfirmOpen.value) return;
    formError.value = '';
    const data = {
        ...form,
        ...(editingBook.value ? {} : { book_mode: formMode.value }),
        category_id: Number(form.category_id),
        isbn: form.isbn.trim() || null,
        description: form.description.trim() || null,
        publication_year: form.publication_year === '' ? null : Number(form.publication_year),
        total_copies: Number(form.total_copies),
        replacement_cost: Number(form.replacement_cost),
    };
    saveProcessing.value = true;
    const options = {
        onSuccess: () => {
            saveConfirmOpen.value = false;
            closeForm();
        },
        onError: handleSaveError,
        onFinish: () => {
            saveProcessing.value = false;
        },
    };

    if (editingBook.value) {
        router.post(`/admin_dashboard/books/${editingBook.value.id}`, { ...data, _method: 'put' }, options);
    } else {
        router.post('/admin_dashboard/books', data, options);
    }
};

const confirmDelete = () => {
    if (!deleteTarget.value || deleteProcessing.value) return;

    deleteProcessing.value = true;
    router.delete(`/admin_dashboard/books/${deleteTarget.value.id}`, {
        onSuccess: () => {
            deleteTarget.value = null;
            deleteError.value = '';
        },
        onError: (errors) => {
            deleteError.value = errors.book || 'Unable to delete this book.';
        },
        onFinish: () => { deleteProcessing.value = false; },
    });
};

const confirmRepair = () => {
    if (!repairTarget.value || repairProcessing.value) return;

    repairProcessing.value = true;
    router.post(`/admin_dashboard/books/${repairTarget.value.id}/restore-damaged`, {}, {
        preserveScroll: true,
        onSuccess: () => {
            repairTarget.value = null;
            repairError.value = '';
        },
        onError: (errors) => {
            repairError.value = errors.book || 'Unable to restore this copy.';
        },
        onFinish: () => { repairProcessing.value = false; },
    });
};
</script>

<template>
    <Head title="Book Management" />

    <AdminLayout title="Books" :prototype-mode="props.prototypeMode">
        <div class="space-y-6">
            <div
                v-if="page.props.flash?.status"
                role="status"
                class="rounded-xl border border-[#40916C]/30 bg-white px-4 py-3 text-sm font-medium text-[#1B4332]"
            >
                {{ page.props.flash.status }}
            </div>
            <div
                v-if="deleteError || repairError || page.props.errors?.book"
                role="alert"
                class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
            >
                {{ deleteError || repairError || page.props.errors?.book }}
            </div>
            <p v-if="categorySyncError" role="status" class="text-xs text-amber-700">{{ categorySyncError }}</p>
            <p v-else-if="categoriesRefreshing" role="status" class="text-xs text-gray-500">Refreshing categories…</p>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <SummaryCard label="Total Titles" :value="props.summary.titles"><template #icon><BookOpen class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Total Copies" :value="props.summary.totalCopies"><template #icon><BookCopy class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Available Copies" :value="props.summary.availableCopies"><template #icon><BookCheck class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Borrowed Copies" :value="props.summary.borrowedCopies"><template #icon><BookCopy class="h-4 w-4" /></template></SummaryCard>
                <SummaryCard label="Unavailable Books" :value="props.summary.unavailable" :tone="props.summary.unavailable > 0 ? 'warning' : 'default'"><template #icon><BookOpen class="h-4 w-4" /></template></SummaryCard>
            </div>

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs">
                <div class="flex flex-1 flex-wrap items-center gap-2.5">
                    <div class="relative flex-1 min-w-48">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                        <input v-model="search" type="text" placeholder="Search title, author, ISBN, or book ID..." class="w-full rounded-xl border border-stone-200 pl-9 pr-3 py-2 text-sm focus:border-[#40916C] focus:outline-none" />
                    </div>
                    <select v-model="categoryFilter" class="rounded-xl border border-stone-200 px-3 py-2 text-sm">
                            <option value="All">All Categories</option>
                            <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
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

                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="openAdd('new')" :disabled="categories.length === 0" class="inline-flex items-center gap-1.5 rounded-xl bg-[#1B4332] px-4 py-2 text-xs font-semibold text-white hover:bg-[#40916C] disabled:cursor-not-allowed disabled:opacity-50">
                        <Plus class="h-4 w-4" /> Add Book
                    </button>
                    <button type="button" @click="openAdd('existing')" :disabled="categories.length === 0" class="inline-flex items-center gap-1.5 rounded-xl border border-[#1B4332] bg-white px-4 py-2 text-xs font-semibold text-[#1B4332] hover:bg-[#F8F5EE] disabled:cursor-not-allowed disabled:opacity-50">
                        <Plus class="h-4 w-4" /> Add Existing Book
                    </button>
                </div>
            </div>
            <p v-if="categories.length === 0" class="text-sm text-amber-800">
                Add a category before adding books.
            </p>

            <EmptyState v-if="paginatedBooks.length === 0" title="No books found" />

            <div v-else-if="viewMode === 'list'" class="overflow-x-auto rounded-2xl border border-stone-200/80 bg-white shadow-xs">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-100 bg-[#F8F5EE]/70 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Book Identifier</th>
                            <th class="px-4 py-3">ISBN</th>
                            <th class="px-4 py-3">Title & Author</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3">Qty (Avail/Total)</th>
                            <th class="px-4 py-3">Damaged / Destroyed</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="book in paginatedBooks" :key="book.id" class="hover:bg-[#F8F5EE]/40">
                            <td class="px-4 py-3 font-mono text-xs">{{ book.bookCode }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ book.isbn }}</td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-[#1F2937]">{{ book.title }}</p>
                                <p class="text-xs text-gray-500">{{ book.author }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ book.category }}</td>
                            <td class="px-4 py-3 text-xs font-semibold">{{ book.availableCopies }} / {{ book.totalCopies }}</td>
                            <td class="px-4 py-3 text-xs">{{ book.damagedCopies }} / {{ book.destroyedCopies }}</td>
                            <td class="px-4 py-3"><StatusBadge :status="book.availableCopies > 0 ? 'Available' : 'Unavailable'" /></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <button
                                        type="button"
                                        :aria-label="`View ${book.title}`"
                                        :title="`View ${book.title}`"
                                        @click="viewBook = book"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-stone-200 text-gray-600 transition hover:border-[#40916C] hover:bg-[#F8F5EE] hover:text-[#1B4332] focus:outline-none focus:ring-2 focus:ring-[#40916C]/40"
                                    >
                                        <Eye class="h-4 w-4" />
                                    </button>
                                    <button
                                        type="button"
                                        :aria-label="`Edit ${book.title}`"
                                        :title="`Edit ${book.title}`"
                                        @click="openEdit(book)"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-stone-200 text-[#1B4332] transition hover:border-[#40916C] hover:bg-[#F8F5EE] focus:outline-none focus:ring-2 focus:ring-[#40916C]/40"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </button>
                                    <button
                                        v-if="book.damagedCopies > 0"
                                        type="button"
                                        :aria-label="`Restore a damaged copy of ${book.title}`"
                                        :title="`Restore a damaged copy (${book.damagedCopies} available)`"
                                        @click="repairTarget = book; repairError = ''"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[#40916C]/30 bg-[#D8F3DC]/50 text-[#1B4332] transition hover:bg-[#D8F3DC]"
                                    >
                                        <RefreshCw class="h-4 w-4" />
                                    </button>
                                    <button
                                        type="button"
                                        :aria-label="`Delete ${book.title}`"
                                        :title="`Delete ${book.title}`"
                                        @click="deleteTarget = book; deleteError = ''"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-red-100 bg-red-50 text-red-700 transition hover:border-red-200 hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-300"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <div v-for="book in paginatedBooks" :key="book.id" class="flex gap-4 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-xs transition hover:shadow-md">
                    <div class="flex aspect-[3/4] w-20 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-[#F8F5EE] sm:w-24">
                        <img
                            v-if="book.coverImageUrl"
                            :src="book.coverImageUrl"
                            :alt="`${book.title} cover`"
                            class="h-full w-full object-cover"
                        />
                        <BookOpen v-else class="h-8 w-8 text-[#40916C]" />
                    </div>
                    <div class="flex min-w-0 flex-1 flex-col">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="line-clamp-2 font-serif text-base font-semibold text-[#1B4332]">{{ book.title }}</h3>
                                <p class="mt-1 truncate text-xs text-gray-500">{{ book.author }}</p>
                            </div>
                            <StatusBadge class="shrink-0" :status="book.availableCopies > 0 ? 'Available' : 'Unavailable'" />
                        </div>
                        <p class="mt-3 text-xs text-gray-600">ISBN: {{ book.isbn || 'Not provided' }}</p>
                        <p class="mt-1 font-mono text-[11px] text-gray-500">{{ book.bookCode }}</p>
                        <p class="mt-1 text-xs font-medium text-[#1B4332]">{{ book.availableCopies }}/{{ book.totalCopies }} copies available</p>
                        <p class="mt-1 text-xs text-gray-500">Damaged {{ book.damagedCopies }} · Destroyed {{ book.destroyedCopies }}</p>
                        <div class="mt-auto flex justify-end gap-1 border-t border-stone-100 pt-3">
                            <button
                                type="button"
                                :aria-label="`View ${book.title}`"
                                :title="`View ${book.title}`"
                                @click="viewBook = book"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-stone-200 text-gray-600 hover:bg-[#F8F5EE] hover:text-[#1B4332]"
                            >
                                <Eye class="h-4 w-4" />
                            </button>
                            <button
                                type="button"
                                :aria-label="`Edit ${book.title}`"
                                :title="`Edit ${book.title}`"
                                @click="openEdit(book)"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-stone-200 text-[#1B4332] hover:bg-[#F8F5EE]"
                            >
                                <Pencil class="h-4 w-4" />
                            </button>
                            <button
                                v-if="book.damagedCopies > 0"
                                type="button"
                                :aria-label="`Restore a damaged copy of ${book.title}`"
                                :title="`Restore a damaged copy (${book.damagedCopies} available)`"
                                @click="repairTarget = book; repairError = ''"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-[#40916C]/30 bg-[#D8F3DC]/50 text-[#1B4332] hover:bg-[#D8F3DC]"
                            >
                                <RefreshCw class="h-4 w-4" />
                            </button>
                            <button
                                type="button"
                                :aria-label="`Delete ${book.title}`"
                                :title="`Delete ${book.title}`"
                                @click="deleteTarget = book; deleteError = ''"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-red-100 bg-red-50 text-red-700 hover:bg-red-100"
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <PaginationBar v-model:page="pageNum" :total-pages="totalPages" :total-items="filteredBooks.length" />
        </div>

        <!-- Add/Edit Book Modal -->
        <div v-if="formOpen" class="fixed inset-0 z-50 overflow-y-auto bg-black/40 p-4">
            <form class="mx-auto my-8 w-full max-w-2xl rounded-2xl bg-white p-5 shadow-xl sm:p-6" novalidate @submit.prevent="saveBook">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-serif text-lg font-semibold">
                        {{ editingBook ? 'Edit Book' : (formMode === 'existing' ? 'Add Existing Book' : 'Add New Book') }}
                    </h3>
                    <button type="button" aria-label="Close book form" :disabled="saveProcessing" @click="closeForm"><X class="h-4 w-4 text-gray-400" /></button>
                </div>
                <p v-if="formError" class="mb-3 text-xs font-medium text-red-600">{{ formError }}</p>
                <p v-if="isbnGenerationError" role="alert" class="mb-3 text-xs font-medium text-red-600">{{ isbnGenerationError }}</p>
                <p v-if="isbnLookupError" role="alert" class="mb-3 text-xs font-medium text-red-600">{{ isbnLookupError }}</p>
                <p v-if="isbnLookupMessage" role="status" class="mb-3 rounded-lg bg-[#D8F3DC]/50 px-3 py-2 text-xs text-[#1B4332]">{{ isbnLookupMessage }}</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="sm:col-span-2">
                        <label for="book-code" class="mb-1 block font-medium">Generated Book Identifier</label>
                        <input id="book-code" v-model="form.book_code" readonly class="w-full cursor-not-allowed rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 font-mono text-xs text-gray-600" />
                    </div>
                    <div>
                        <label for="book-isbn" class="mb-1 block font-medium">ISBN</label>
                        <div class="flex gap-2">
                            <input
                                id="book-isbn"
                                v-model="form.isbn"
                                maxlength="11"
                                inputmode="numeric"
                                autocomplete="off"
                                :required="!editingBook"
                                :pattern="editingBook ? undefined : '[0-9]{10,11}'"
                                title="Enter 10 or 11 digits only."
                                :readonly="(formMode === 'new' && !editingBook) || !!existingBook"
                                @input="handleIsbnInput"
                                class="min-w-0 flex-1 rounded-xl border border-stone-200 px-3 py-2 read-only:bg-stone-50"
                            />
                            <button
                                v-if="formMode === 'new' && !editingBook"
                                type="button"
                                :disabled="isbnGenerationLoading"
                                @click="generateNewIsbn"
                                class="shrink-0 rounded-xl border border-stone-200 px-3 py-2 font-semibold text-[#1B4332] disabled:opacity-50"
                            >
                                {{ isbnGenerationLoading ? 'Generating…' : 'Generate ISBN' }}
                            </button>
                            <button v-if="formMode === 'existing' && !existingBook" type="button" :disabled="isbnLookupLoading" @click="lookupExistingIsbn" class="shrink-0 rounded-xl border border-stone-200 px-3 py-2 font-semibold text-[#1B4332] disabled:opacity-50">
                                {{ isbnLookupLoading ? 'Checking…' : 'Look Up' }}
                            </button>
                            <button v-if="existingBook" type="button" @click="changeExistingIsbn" class="shrink-0 rounded-xl border border-stone-200 px-3 py-2 font-semibold text-[#1B4332]">
                                Change ISBN
                            </button>
                        </div>
                        <p v-if="formErrors.isbn" role="alert" class="mt-1 text-[11px] text-red-600">{{ formErrors.isbn }}</p>
                    </div>
                    <div>
                        <label for="book-title" class="mb-1 block font-medium">Book Title *</label>
                        <input id="book-title" v-model="form.title" required maxlength="255" :readonly="!!existingBook" class="w-full rounded-xl border border-stone-200 px-3 py-2 read-only:bg-stone-50" />
                        <p v-if="formErrors.title" role="alert" class="mt-1 text-[11px] text-red-600">{{ formErrors.title }}</p>
                    </div>
                    <div>
                        <label for="book-author" class="mb-1 block font-medium">Author *</label>
                        <input id="book-author" v-model="form.author" required maxlength="255" :readonly="!!existingBook" class="w-full rounded-xl border border-stone-200 px-3 py-2 read-only:bg-stone-50" />
                        <p v-if="formErrors.author" role="alert" class="mt-1 text-[11px] text-red-600">{{ formErrors.author }}</p>
                    </div>
                    <div>
                        <label for="book-category" class="mb-1 block font-medium">Category *</label>
                        <select id="book-category" v-model="form.category_id" required :disabled="!!existingBook" class="w-full rounded-xl border border-stone-200 px-3 py-2 disabled:bg-stone-50">
                            <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                        </select>
                        <p v-if="formErrors.category_id" role="alert" class="mt-1 text-[11px] text-red-600">{{ formErrors.category_id }}</p>
                    </div>
                    <div>
                        <label for="publication-year" class="mb-1 block font-medium">Publication Year</label>
                        <input id="publication-year" v-model="form.publication_year" type="number" min="1901" max="2155" :readonly="!!existingBook" class="w-full rounded-xl border border-stone-200 px-3 py-2 read-only:bg-stone-50" />
                        <p v-if="formErrors.publication_year" role="alert" class="mt-1 text-[11px] text-red-600">{{ formErrors.publication_year }}</p>
                    </div>
                    <div>
                        <label for="total-copies" class="mb-1 block font-medium">{{ existingBook ? 'Additional Copies *' : 'Total Copies *' }}</label>
                        <input id="total-copies" v-model="form.total_copies" type="number" :min="editingBook ? 0 : 1" required class="w-full rounded-xl border border-stone-200 px-3 py-2" />
                        <p v-if="formErrors.total_copies" role="alert" class="mt-1 text-[11px] text-red-600">{{ formErrors.total_copies }}</p>
                    </div>
                    <div>
                        <label for="replacement-cost" class="mb-1 block font-medium">Replacement Cost (PHP) *</label>
                        <input id="replacement-cost" v-model="form.replacement_cost" type="number" min="0" max="99999999.99" step="0.01" required :readonly="!!existingBook" class="w-full rounded-xl border border-stone-200 px-3 py-2 read-only:bg-stone-50" />
                        <p v-if="formErrors.replacement_cost" role="alert" class="mt-1 text-[11px] text-red-600">{{ formErrors.replacement_cost }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="cover-image" class="mb-1 block font-medium">Upload Cover Image</label>
                        <input
                            ref="coverFileInput"
                            id="cover-image"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            @change="handleCoverUpload"
                            :disabled="!!existingBook"
                            class="block w-full rounded-xl border border-stone-200 px-3 py-2 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-[#D8F3DC] file:px-3 file:py-1.5 file:font-semibold file:text-[#1B4332]"
                        />
                        <p class="mt-1 text-[11px] text-gray-500">JPG, PNG, or WebP. Maximum file size: 5 MB.</p>
                        <p v-if="formErrors.cover_image" role="alert" class="mt-1 text-[11px] text-red-600">{{ formErrors.cover_image }}</p>
                        <div v-if="coverPreview" class="mt-3 flex items-start gap-3">
                            <img :src="coverPreview" alt="Book cover preview" class="h-28 w-20 rounded-lg border border-stone-200 object-cover shadow-sm" />
                            <button
                                v-if="form.cover_image"
                                type="button"
                                @click="clearCoverUpload"
                                class="rounded-lg border border-stone-200 px-3 py-1.5 text-xs font-medium text-gray-600 hover:bg-stone-50"
                            >
                                Remove selected image
                            </button>
                        </div>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="book-description" class="mb-1 block font-medium">Description</label>
                        <textarea id="book-description" v-model="form.description" rows="3" :readonly="!!existingBook" class="w-full rounded-xl border border-stone-200 px-3 py-2 read-only:bg-stone-50" />
                    </div>
                </div>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" :disabled="saveProcessing" @click="closeForm" class="rounded-xl border border-stone-200 px-4 py-2 text-xs font-semibold disabled:opacity-50">Cancel</button>
                    <button
                        type="submit"
                        :disabled="saveProcessing || isbnGenerationLoading || (formMode === 'new' && !editingBook && !form.isbn) || (formMode === 'existing' && !existingBook)"
                        class="rounded-xl bg-[#1B4332] px-4 py-2 text-xs font-semibold text-white hover:bg-[#40916C] disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ saveProcessing ? 'Saving…' : (existingBook ? 'Add Copies' : (editingBook ? 'Save Changes' : 'Save Book')) }}
                    </button>
                </div>
            </form>
        </div>

        <div
            v-if="viewBook"
            class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4 backdrop-blur-[2px]"
            @click.self="viewBook = null"
        >
            <section class="my-auto w-full max-w-3xl overflow-hidden rounded-2xl bg-white shadow-2xl">
                <header class="flex items-start justify-between gap-4 border-b border-stone-100 px-5 py-4 sm:px-7">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-[#40916C]">Book Details</p>
                        <h2 class="mt-1 truncate font-serif text-xl font-semibold text-[#1B4332] sm:text-2xl">{{ viewBook.title }}</h2>
                        <p class="mt-1 text-sm text-gray-600">{{ viewBook.author }}</p>
                    </div>
                    <button
                        type="button"
                        aria-label="Close book details"
                        @click="viewBook = null"
                        class="rounded-lg p-2 text-gray-400 transition hover:bg-stone-100 hover:text-gray-700"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </header>

                <div class="grid gap-6 p-5 sm:grid-cols-[200px_minmax(0,1fr)] sm:p-7">
                    <div class="mx-auto flex aspect-[3/4] w-40 items-center justify-center overflow-hidden rounded-xl bg-[#F8F5EE] sm:mx-0 sm:w-full">
                        <img
                            v-if="viewBook.coverImageUrl"
                            :src="viewBook.coverImageUrl"
                            :alt="`${viewBook.title} cover`"
                            class="h-full w-full object-cover"
                        />
                        <BookOpen v-else class="h-12 w-12 text-[#40916C]" />
                    </div>

                    <div class="min-w-0 space-y-5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-[#D8F3DC] px-3 py-1 text-xs font-semibold text-[#1B4332]">{{ viewBook.category }}</span>
                            <StatusBadge :status="viewBook.availableCopies > 0 ? 'Available' : 'Unavailable'" />
                        </div>

                        <dl class="grid grid-cols-2 gap-3">
                            <div class="rounded-xl border border-stone-100 bg-[#F8F5EE]/60 p-3">
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">ISBN</dt>
                                <dd class="mt-1 break-all text-sm font-medium text-[#1F2937]">{{ viewBook.isbn || 'Not provided' }}</dd>
                            </div>
                            <div class="rounded-xl border border-stone-100 bg-[#F8F5EE]/60 p-3">
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Published</dt>
                                <dd class="mt-1 text-sm font-medium text-[#1F2937]">{{ viewBook.publicationYear || 'Not provided' }}</dd>
                            </div>
                            <div class="rounded-xl border border-stone-100 bg-[#F8F5EE]/60 p-3">
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Available Copies</dt>
                                <dd class="mt-1 text-sm font-medium text-[#1F2937]">{{ viewBook.availableCopies }} of {{ viewBook.totalCopies }}</dd>
                            </div>
                            <div class="rounded-xl border border-stone-100 bg-[#F8F5EE]/60 p-3">
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Damaged / Destroyed</dt>
                                <dd class="mt-1 text-sm font-medium text-[#1F2937]">{{ viewBook.damagedCopies }} / {{ viewBook.destroyedCopies }}</dd>
                            </div>
                            <div class="rounded-xl border border-stone-100 bg-[#F8F5EE]/60 p-3">
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Replacement Cost</dt>
                                <dd class="mt-1 text-sm font-medium text-[#1F2937]">₱{{ Number(viewBook.replacementCost).toFixed(2) }}</dd>
                            </div>
                            <div class="rounded-xl border border-stone-100 bg-[#F8F5EE]/60 p-3">
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Book Identifier</dt>
                                <dd class="mt-1 break-all font-mono text-sm font-medium text-[#1F2937]">{{ viewBook.bookCode }}</dd>
                            </div>
                        </dl>

                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500">Description</h3>
                            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-gray-700">
                                {{ viewBook.description || 'No description has been added for this book.' }}
                            </p>
                        </div>
                    </div>
                </div>

                <footer class="flex justify-end border-t border-stone-100 px-5 py-4 sm:px-7">
                    <button type="button" @click="viewBook = null" class="rounded-xl bg-[#1B4332] px-4 py-2 text-sm font-semibold text-white hover:bg-[#40916C]">
                        Close
                    </button>
                </footer>
            </section>
        </div>

        <ConfirmModal
            :open="saveConfirmOpen"
            :title="editingBook ? 'Save book changes?' : (existingBook ? 'Add copies to inventory?' : 'Add book?')"
            :record-name="form.title"
            :description="editingBook
                ? 'Save the updated book details and inventory. Existing borrowing history will remain unchanged.'
                : (existingBook ? `Add ${form.total_copies} copies of this existing book to inventory?` : 'Add this book to the library catalog?')"
            :confirm-label="editingBook ? 'Save Changes' : (existingBook ? 'Add Copies' : 'Add Book')"
            :variant="editingBook ? 'warning' : 'success'"
            :loading="saveProcessing"
            :error="formError"
            @close="saveConfirmOpen = false"
            @confirm="confirmSaveBook"
        />
        <ConfirmModal
            :open="!!deleteTarget"
            title="Delete Book?"
            :record-name="deleteTarget?.title"
            description="This removes the book from the catalog permanently. Books with borrowing history cannot be deleted."
            confirm-label="Delete Book"
            variant="destructive"
            :loading="deleteProcessing"
            :error="deleteError"
            @close="deleteTarget = null"
            @confirm="confirmDelete"
        />
        <ConfirmModal
            :open="!!repairTarget"
            title="Restore Repaired Copy?"
            :record-name="repairTarget?.title"
            description="This will increase available inventory by one repaired copy."
            confirm-label="Restore Copy"
            variant="success"
            :loading="repairProcessing"
            :error="repairError"
            @close="repairTarget = null"
            @confirm="confirmRepair"
        />
    </AdminLayout>
</template>
