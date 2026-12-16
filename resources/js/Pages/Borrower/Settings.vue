<script setup>
import { ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import ToggleSwitch from '@/Components/ToggleSwitch.vue';

const props = defineProps({
    notificationPreferences: { type: Object, required: true },
    deletionAssessment: { type: Object, required: true },
});

const page = usePage();
const activeSection = ref('password');
const passwordConfirmOpen = ref(false);
const notificationResetConfirmOpen = ref(false);
const deleteConfirmOpen = ref(false);
const sections = [
    { key: 'password', label: 'Change Password' },
    { key: 'notifications', label: 'Notification Preferences' },
];
const notificationLabels = {
    borrowing_request_updates: 'Borrowing Request Updates',
    return_request_updates: 'Return Request Updates',
    due_date_reminders: 'Due Date Reminders',
    overdue_book_alerts: 'Overdue Book Alerts',
    fine_notifications: 'Fine Notifications',
    library_announcements: 'Library Announcements',
};
const password = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});
const notifications = useForm({
    notifications: Object.fromEntries(
        Object.keys(notificationLabels).map((key) => [key, props.notificationPreferences[key] ?? true]),
    ),
});
const resetNotificationsForm = useForm({});
const deleteAccountForm = useForm({ current_password: '' });
const currencyFormatter = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' });

const formatPeso = (amount) => currencyFormatter.format(Number(amount) || 0);

const savePassword = () => { passwordConfirmOpen.value = true; };
const confirmSavePassword = () => password.put('/borrower_dashboard/password', {
    preserveScroll: true,
    onSuccess: () => {
        passwordConfirmOpen.value = false;
        password.reset();
    },
});
const cancelPassword = () => {
    password.reset();
    password.clearErrors();
};
const saveNotifications = () => notifications.put('/borrower_dashboard/settings/notifications', {
    preserveScroll: true,
    onSuccess: () => notifications.defaults(),
});
const resetNotifications = () => {
    notificationResetConfirmOpen.value = true;
};
const confirmResetNotifications = () => {
    resetNotificationsForm.post('/borrower_dashboard/settings/notifications/reset', {
        preserveScroll: true,
        onSuccess: () => {
            notificationResetConfirmOpen.value = false;
            notifications.notifications = Object.fromEntries(
                Object.keys(notificationLabels).map((key) => [key, true]),
            );
            notifications.defaults();
        },
    });
};
const openDeleteConfirm = () => {
    if (!props.deletionAssessment.canDelete) return;

    deleteAccountForm.reset();
    deleteAccountForm.clearErrors();
    deleteConfirmOpen.value = true;
};
const cancelDeleteConfirm = () => {
    if (deleteAccountForm.processing) return;

    deleteConfirmOpen.value = false;
    deleteAccountForm.reset();
    deleteAccountForm.clearErrors();
};
const confirmDeleteAccount = () => {
    if (!props.deletionAssessment.canDelete || deleteAccountForm.processing) return;

    deleteAccountForm.delete('/borrower_dashboard/account', {
        preserveScroll: true,
        onSuccess: () => {
            deleteConfirmOpen.value = false;
        },
    });
};
</script>

<template>
    <Head title="Settings" />
    <BorrowerLayout title="Settings">
        <div class="w-full space-y-5">
            <div>
                <p class="text-sm text-gray-600">Manage your password and notification preferences.</p>
            </div>

            <p
                v-if="page.props.flash?.status"
                role="status"
                class="rounded-xl border border-[#40916C]/30 bg-white px-4 py-3 text-sm font-medium text-[#1B4332]"
            >
                {{ page.props.flash.status }}
            </p>

            <div class="grid items-start gap-5 lg:grid-cols-[210px_minmax(0,1fr)]">
                <nav aria-label="Settings sections" class="flex gap-2 overflow-x-auto rounded-xl border border-stone-200/80 bg-white p-2 lg:flex-col">
                    <button
                        v-for="section in sections"
                        :key="section.key"
                        type="button"
                        :aria-current="activeSection === section.key ? 'page' : undefined"
                        aria-controls="borrower-settings-content"
                        class="shrink-0 rounded-lg px-3 py-2.5 text-left text-sm font-medium transition-colors"
                        :class="activeSection === section.key
                            ? 'bg-[#D8F3DC] text-[#1B4332]'
                            : 'text-gray-600 hover:bg-stone-50'"
                        @click="activeSection = section.key"
                    >
                        {{ section.label }}
                    </button>
                </nav>

                <section id="borrower-settings-content" aria-live="polite" class="min-w-0 rounded-2xl border border-stone-200/80 bg-white p-5 sm:p-6">
                    <form v-if="activeSection === 'password'" class="space-y-5" @submit.prevent="savePassword">
                        <div>
                            <h2 class="text-lg font-semibold text-[#1B4332]">Change Password</h2>
                            <p class="mt-1 text-sm text-gray-600">Verify your current password before choosing a new one.</p>
                        </div>
                        <div class="grid gap-4 md:grid-cols-2">
                            <PasswordInput
                                v-model="password.current_password"
                                id="borrower-current-password"
                                label="Current Password"
                                autocomplete="current-password"
                                :error="password.errors.current_password"
                            />
                            <PasswordInput
                                v-model="password.password"
                                id="borrower-new-password"
                                label="New Password"
                                autocomplete="new-password"
                                :minlength="8"
                                :error="password.errors.password"
                            />
                            <PasswordInput
                                v-model="password.password_confirmation"
                                id="borrower-confirm-password"
                                label="Confirm New Password"
                                autocomplete="new-password"
                                :minlength="8"
                            />
                        </div>
                        <div class="flex justify-end gap-2 border-t border-stone-100 pt-4">
                            <button type="button" class="rounded-lg border border-stone-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-stone-50" @click="cancelPassword">
                                Cancel
                            </button>
                            <button :disabled="password.processing" class="rounded-lg bg-[#1B4332] px-4 py-2 text-sm font-semibold text-white hover:bg-[#40916C] disabled:opacity-50">
                                {{ password.processing ? 'Saving…' : 'Save Changes' }}
                            </button>
                        </div>
                    </form>

                    <form v-else class="space-y-5" @submit.prevent="saveNotifications">
                        <div>
                            <h2 class="text-lg font-semibold text-[#1B4332]">Notification Preferences</h2>
                            <p class="mt-1 text-sm text-gray-600">Account and security notifications remain available regardless of these preferences.</p>
                        </div>
                        <p v-if="Object.keys(notifications.errors).length" role="alert" class="text-sm text-red-600">
                            {{ Object.values(notifications.errors).join(' ') }}
                        </p>
                        <div class="space-y-4">
                            <ToggleSwitch
                                v-for="(label, key) in notificationLabels"
                                :key="key"
                                v-model="notifications.notifications[key]"
                                :label="label"
                            />
                        </div>
                        <div class="flex flex-wrap justify-end gap-2 border-t border-stone-100 pt-4">
                            <button type="button" :disabled="resetNotificationsForm.processing" class="mr-auto rounded-lg border border-stone-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-stone-50 disabled:opacity-50" @click="resetNotifications">
                                Reset to Default
                            </button>
                            <button :disabled="notifications.processing" class="rounded-lg bg-[#1B4332] px-4 py-2 text-sm font-semibold text-white hover:bg-[#40916C] disabled:opacity-50">
                                {{ notifications.processing ? 'Saving…' : 'Save Changes' }}
                            </button>
                        </div>
                    </form>
                </section>
            </div>

            <section aria-labelledby="delete-account-heading" class="rounded-2xl border border-red-200 bg-white p-5 sm:p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="max-w-2xl">
                        <h2 id="delete-account-heading" class="text-lg font-semibold text-red-800">Delete Account</h2>
                        <p class="mt-1 text-sm leading-relaxed text-gray-600">
                            Deleting your account removes your sign-in access. Your borrowing and payment history will be retained.
                        </p>
                        <div
                            v-if="deletionAssessment.unreturnedBooks.length || deletionAssessment.unpaidFineCount"
                            role="alert"
                            class="mt-4 space-y-3 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-800"
                        >
                            <div v-if="deletionAssessment.unreturnedBooks.length">
                                <p class="font-semibold">You can't delete your account because you still have unreturned books, including:</p>
                                <ul class="mt-2 list-disc space-y-1 pl-5">
                                    <li v-for="(book, index) in deletionAssessment.unreturnedBooks" :key="`${book.title}-${index}`">
                                        {{ book.title }} — due {{ book.dueDate || 'date not recorded' }}
                                    </li>
                                </ul>
                            </div>
                            <p v-if="deletionAssessment.unpaidFineCount">
                                You can't delete your account because you have unpaid fines. Outstanding amount:
                                <strong>{{ formatPeso(deletionAssessment.unpaidFineAmount) }}</strong>.
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        :disabled="!deletionAssessment.canDelete || deleteAccountForm.processing"
                        class="shrink-0 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-400 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                        @click="openDeleteConfirm"
                    >
                        Delete Account
                    </button>
                </div>
            </section>
        </div>
        <ConfirmModal
            :open="passwordConfirmOpen"
            title="Change password?"
            description="Your current password will be replaced. Other devices will need the new password when they sign in again."
            confirm-label="Change Password"
            variant="warning"
            :loading="password.processing"
            :error="Object.values(password.errors).join(' ')"
            @close="passwordConfirmOpen = false"
            @confirm="confirmSavePassword"
        />
        <ConfirmModal
            :open="notificationResetConfirmOpen"
            title="Reset notification preferences?"
            description="All optional notification preferences will be re-enabled."
            confirm-label="Reset Preferences"
            variant="warning"
            :loading="resetNotificationsForm.processing"
            :error="Object.values(resetNotificationsForm.errors).join(' ')"
            @close="notificationResetConfirmOpen = false"
            @confirm="confirmResetNotifications"
        />
        <ConfirmModal
            :open="deleteConfirmOpen"
            title="Delete your account?"
            description="Enter your current password to confirm. This action will sign you out of all devices and retain your borrowing history."
            confirm-label="Delete Account"
            variant="destructive"
            :loading="deleteAccountForm.processing"
            :error="deleteAccountForm.errors.deletion"
            @close="cancelDeleteConfirm"
            @confirm="confirmDeleteAccount"
        >
            <template #default>
                <PasswordInput
                    v-model="deleteAccountForm.current_password"
                    id="delete-account-current-password"
                    label="Current Password"
                    autocomplete="current-password"
                    :error="deleteAccountForm.errors.current_password"
                />
            </template>
        </ConfirmModal>
    </BorrowerLayout>
</template>
