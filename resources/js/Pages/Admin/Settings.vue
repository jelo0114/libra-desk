<script setup>
import { reactive, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';
import { useAdminPrototype } from '@/Stores/borrowerPrototypeStore';

defineProps({ prototypeMode: { type: Boolean, default: false } });

const { state, saveLibrarySettings, resetPrototypeData } = useAdminPrototype();

const form = reactive(JSON.parse(JSON.stringify(state.librarySettings)));
const saveConfirm = ref(false);
const resetConfirm = ref(false);

const confirmSave = () => {
    saveLibrarySettings(JSON.parse(JSON.stringify(form)));
    saveConfirm.value = false;
};

const confirmReset = () => {
    resetPrototypeData();
    Object.assign(form, JSON.parse(JSON.stringify(state.librarySettings)));
    resetConfirm.value = false;
};
</script>

<template>
    <Head title="System Settings" />

    <AdminLayout title="Settings" :prototype-mode="prototypeMode">
        <div class="space-y-6">
            <section class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-xs space-y-4">
                <h2 class="font-serif text-base font-semibold">General Settings</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div><label class="block text-xs font-medium mb-1">Library Name</label><input v-model="form.libraryName" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                    <div><label class="block text-xs font-medium mb-1">Contact Email</label><input v-model="form.contactEmail" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                    <div><label class="block text-xs font-medium mb-1">Contact Number</label><input v-model="form.contactNumber" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                    <div><label class="block text-xs font-medium mb-1">Library Address</label><input v-model="form.libraryAddress" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                </div>
            </section>

            <section class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-xs space-y-4">
                <h2 class="font-serif text-base font-semibold">Borrowing & Fine Settings</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                    <div><label class="block text-xs font-medium mb-1">Max Borrowing Limit</label><input v-model.number="form.maxBorrowLimit" type="number" min="1" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                    <div><label class="block text-xs font-medium mb-1">Borrowing Duration (Days)</label><input v-model.number="form.borrowDurationDays" type="number" min="1" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                    <div><label class="block text-xs font-medium mb-1">Daily Overdue Fine Rate (₱)</label><input v-model.number="form.overdueFineRatePerDay" type="number" min="0" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                </div>
                <div class="flex flex-wrap gap-5 pt-2 text-xs">
                    <label class="inline-flex items-center gap-2"><input v-model="form.approvalRequired" type="checkbox" class="accent-[#1B4332]" /> Borrowing Approval Required</label>
                    <label class="inline-flex items-center gap-2"><input v-model="form.releaseConfirmationRequired" type="checkbox" class="accent-[#1B4332]" /> Release Confirmation Required</label>
                    <label class="inline-flex items-center gap-2"><input v-model="form.returnConfirmationRequired" type="checkbox" class="accent-[#1B4332]" /> Return Confirmation Required</label>
                    <label class="inline-flex items-center gap-2"><input v-model="form.enableOverdueFines" type="checkbox" class="accent-[#1B4332]" /> Enable Overdue Fines</label>
                </div>
            </section>

            <div class="flex justify-end gap-3">
                <button type="button" @click="resetConfirm = true" class="rounded-xl border border-stone-200 bg-white px-4 py-2 text-xs font-semibold text-red-600 hover:bg-red-50">
                    Reset to Default
                </button>
                <button type="button" @click="saveConfirm = true" class="rounded-xl bg-[#1B4332] px-4 py-2 text-xs font-semibold text-white hover:bg-[#40916C]">
                    Save Changes
                </button>
            </div>
        </div>

        <ConfirmModal :open="saveConfirm" title="Save System Settings" message="Apply these settings to the shared prototype state?" confirm-label="Save Changes" @close="saveConfirm = false" @confirm="confirmSave" />
        <ConfirmModal :open="resetConfirm" title="Reset Prototype Data" message="Restore all mock data and settings to their original defaults?" confirm-label="Reset All" danger @close="resetConfirm = false" @confirm="confirmReset" />
    </AdminLayout>
</template>
