<script setup>
import { ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import ConfirmModal from '@/Components/Borrower/ConfirmModal.vue';

const props = defineProps({
    settings: { type: Object, required: true },
    accountSettings: { type: Object, required: true },
    notificationPreferences: { type: Object, required: true },
});

const page = usePage();
const form = useForm({
    borrowing_limit: props.settings.borrowingLimit,
    borrowing_days: props.settings.borrowingDays,
    overdue_rate: props.settings.overdueRate,
});
const saveConfirm = ref(false);
const accountForm = useForm({
    compact_layout: props.accountSettings.compactLayout,
    notifications: { ...props.notificationPreferences },
});
const notificationLabels = {
    borrowing: 'Borrowing approvals and rejections',
    returns: 'Return confirmations and rejections',
    reminders: 'Due-date reminders and overdue notices',
    fines: 'Fine assessments and payment updates',
    account: 'Account and profile updates',
};

const saveSettings = () => {
    form.put('/admin_dashboard/settings', {
        preserveScroll: true,
        onSuccess: () => {
            saveConfirm.value = false;
        },
    });
};

const saveAccountSettings = () => accountForm.put('/admin_dashboard/account-settings', { preserveScroll: true });
</script>

<template>
    <Head title="Circulation Settings" />

    <AdminLayout title="Settings">
        <div class="mx-auto max-w-4xl space-y-6">
            <div
                v-if="page.props.flash?.status"
                role="status"
                class="rounded-xl border border-[#40916C]/30 bg-white px-4 py-3 text-sm font-medium text-[#1B4332]"
            >
                {{ page.props.flash.status }}
            </div>

            <section class="space-y-5 rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs sm:p-6">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#40916C]">Account Preferences</p>
                    <h2 class="mt-1 font-serif text-lg font-semibold text-[#1B4332]">Personal Settings</h2>
                </div>
                <form @submit.prevent="saveAccountSettings" class="space-y-4">
                    <label class="flex items-center gap-3 text-sm">
                        <input v-model="accountForm.compact_layout" type="checkbox" class="rounded border-stone-300 text-[#1B4332] focus:ring-[#40916C]" />
                        <span>Use compact page spacing</span>
                    </label>
                    <fieldset class="space-y-3">
                        <legend class="text-xs font-semibold uppercase tracking-wide text-gray-500">Notification Preferences</legend>
                        <label v-for="(label, key) in notificationLabels" :key="key" class="flex items-center gap-3 text-sm">
                            <input v-model="accountForm.notifications[key]" type="checkbox" class="rounded border-stone-300 text-[#1B4332] focus:ring-[#40916C]" />
                            <span>{{ label }}</span>
                        </label>
                    </fieldset>
                    <div class="flex justify-end border-t border-stone-100 pt-4">
                        <button :disabled="accountForm.processing" type="submit" class="rounded-xl bg-[#1B4332] px-4 py-2 text-sm font-semibold text-white hover:bg-[#40916C] disabled:opacity-50">
                            Save Preferences
                        </button>
                    </div>
                </form>
            </section>

            <section class="space-y-5 rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs sm:p-6">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#40916C]">Library Rules</p>
                    <h2 class="mt-1 font-serif text-lg font-semibold text-[#1B4332]">Circulation Settings</h2>
                    <p class="mt-1 text-sm text-gray-600">These rules are used for borrower requests, release dates, and overdue estimates.</p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="borrowing-limit" class="mb-1 block text-xs font-medium text-gray-700">Maximum Borrowing Limit</label>
                        <input
                            id="borrowing-limit"
                            v-model.number="form.borrowing_limit"
                            type="number"
                            min="1"
                            max="100"
                            required
                            class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm focus:border-[#40916C] focus:outline-none"
                        />
                        <p v-if="form.errors.borrowing_limit" role="alert" class="mt-1 text-xs text-red-600">{{ form.errors.borrowing_limit }}</p>
                    </div>
                    <div>
                        <label for="borrowing-days" class="mb-1 block text-xs font-medium text-gray-700">Borrowing Period (Days)</label>
                        <input
                            id="borrowing-days"
                            v-model.number="form.borrowing_days"
                            type="number"
                            min="1"
                            max="365"
                            required
                            class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm focus:border-[#40916C] focus:outline-none"
                        />
                        <p v-if="form.errors.borrowing_days" role="alert" class="mt-1 text-xs text-red-600">{{ form.errors.borrowing_days }}</p>
                    </div>
                    <div>
                        <label for="overdue-rate" class="mb-1 block text-xs font-medium text-gray-700">Overdue Fine (PHP / Day)</label>
                        <input
                            id="overdue-rate"
                            v-model.number="form.overdue_rate"
                            type="number"
                            min="0"
                            max="100000"
                            step="0.01"
                            required
                            class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm focus:border-[#40916C] focus:outline-none"
                        />
                        <p v-if="form.errors.overdue_rate" role="alert" class="mt-1 text-xs text-red-600">{{ form.errors.overdue_rate }}</p>
                    </div>
                </div>

                <div class="flex justify-end border-t border-stone-100 pt-4">
                    <button
                        type="button"
                        :disabled="form.processing"
                        @click="saveConfirm = true"
                        class="rounded-xl bg-[#1B4332] px-4 py-2 text-sm font-semibold text-white hover:bg-[#40916C] disabled:opacity-50"
                    >
                        Save Changes
                    </button>
                </div>
            </section>
        </div>

        <ConfirmModal
            :open="saveConfirm"
            title="Save Circulation Settings"
            message="Apply these borrowing limits, duration, and overdue fine rate to the library?"
            confirm-label="Save Settings"
            @close="saveConfirm = false"
            @confirm="saveSettings"
        />
    </AdminLayout>
</template>
