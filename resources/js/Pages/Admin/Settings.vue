<script setup>
import { ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import ToggleSwitch from '@/Components/ToggleSwitch.vue';

const props = defineProps({
    circulationSettings: { type: Object, required: true },
    fineSettings: { type: Object, required: true },
    systemSettings: { type: Object, required: true },
    librarySettings: { type: Object, required: true },
});

const page = usePage();
const activeSection = ref('password');
const passwordConfirmOpen = ref(false);
const policySaveConfirmOpen = ref(false);
const policyResetConfirmOpen = ref(false);
const notificationResetConfirmOpen = ref(false);
const sections = [
    { key: 'password', label: 'Change Password' },
    { key: 'policies', label: 'Borrowing Policy' },
    { key: 'notifications', label: 'System Notifications' },
];
const notificationLabels = {
    new_borrowing_requests: 'New Borrowing Requests',
    new_return_requests: 'New Return Requests',
    overdue_books: 'Overdue Book Alerts',
    low_book_inventory: 'Low Book Inventory',
    new_borrower_registration: 'New Borrower Registration',
    fine_payment_updates: 'Fine Payment Updates',
    damaged_book_alerts: 'Damaged Book Alerts',
    destroyed_book_alerts: 'Destroyed Book Alerts',
    lost_book_alerts: 'Lost Book Alerts',
};
const defaultPolicy = () => ({
    library: { gcash_account_name: '', gcash_account_number: '' },
    circulation: {
        borrowing_limit: 3,
        borrowing_days: 3,
        overdue_rate: 5,
        require_borrowing_approval: true,
        require_return_confirmation: true,
        exclude_weekends: true,
        block_unpaid_fines: false,
    },
    fine: {
        damaged_book_fine: 0,
        destroyed_book_fine: 0,
        lost_book_fine: 0,
    },
});
const password = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});
const policy = useForm({
    library: {
        gcash_account_name: props.librarySettings.gcash_account_name || '',
        gcash_account_number: props.librarySettings.gcash_account_number || '',
    },
    circulation: {
        borrowing_limit: props.circulationSettings.borrowing_limit,
        borrowing_days: props.circulationSettings.borrowing_days,
        overdue_rate: props.circulationSettings.overdue_rate,
        require_borrowing_approval: props.circulationSettings.require_borrowing_approval,
        require_return_confirmation: props.circulationSettings.require_return_confirmation,
        exclude_weekends: props.circulationSettings.exclude_weekends,
        block_unpaid_fines: props.circulationSettings.block_unpaid_fines,
    },
    fine: {
        damaged_book_fine: props.fineSettings.damaged_book_fine,
        destroyed_book_fine: props.fineSettings.destroyed_book_fine,
        lost_book_fine: props.fineSettings.lost_book_fine,
    },
});
const notifications = useForm({
    admin_notification_preferences: Object.fromEntries(
        Object.keys(notificationLabels).map((key) => [
            key,
            props.systemSettings.admin_notification_preferences?.[key] ?? true,
        ]),
    ),
});
const resetPoliciesForm = useForm({});
const resetNotificationsForm = useForm({});

const savePassword = () => { passwordConfirmOpen.value = true; };
const confirmSavePassword = () => password.put('/admin_dashboard/password', {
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
const savePolicies = () => { policySaveConfirmOpen.value = true; };
const confirmSavePolicies = () => policy.put('/admin_dashboard/settings/policies', {
    preserveScroll: true,
    onSuccess: () => {
        policySaveConfirmOpen.value = false;
        policy.defaults();
    },
});
const cancelPolicies = () => {
    policy.library = {
        gcash_account_name: props.librarySettings.gcash_account_name || '',
        gcash_account_number: props.librarySettings.gcash_account_number || '',
    };
    policy.circulation = {
        borrowing_limit: props.circulationSettings.borrowing_limit,
        borrowing_days: props.circulationSettings.borrowing_days,
        overdue_rate: props.circulationSettings.overdue_rate,
        require_borrowing_approval: props.circulationSettings.require_borrowing_approval,
        require_return_confirmation: props.circulationSettings.require_return_confirmation,
        exclude_weekends: props.circulationSettings.exclude_weekends,
        block_unpaid_fines: props.circulationSettings.block_unpaid_fines,
    };
    policy.fine = {
        damaged_book_fine: props.fineSettings.damaged_book_fine,
        destroyed_book_fine: props.fineSettings.destroyed_book_fine,
        lost_book_fine: props.fineSettings.lost_book_fine,
    };
    policy.clearErrors();
};
const resetPolicies = () => {
    policyResetConfirmOpen.value = true;
};
const confirmResetPolicies = () => {
    resetPoliciesForm.post('/admin_dashboard/settings/policies/reset', {
        preserveScroll: true,
        onSuccess: () => {
            policyResetConfirmOpen.value = false;
            Object.assign(policy, defaultPolicy());
            policy.defaults();
        },
    });
};
const saveNotifications = () => notifications.put('/admin_dashboard/settings/notifications', {
    preserveScroll: true,
    onSuccess: () => notifications.defaults(),
});
const resetNotifications = () => {
    notificationResetConfirmOpen.value = true;
};
const confirmResetNotifications = () => {
    resetNotificationsForm.post('/admin_dashboard/settings/notifications/reset', {
        preserveScroll: true,
        onSuccess: () => {
            notificationResetConfirmOpen.value = false;
            notifications.admin_notification_preferences = Object.fromEntries(
                Object.keys(notificationLabels).map((key) => [key, true]),
            );
            notifications.defaults();
        },
    });
};
</script>

<template>
    <Head title="Settings" />
    <AdminLayout title="Settings">
        <div class="w-full space-y-5">
            <div>
                <p class="text-sm text-gray-600">Manage account security, borrowing policies, and system alerts.</p>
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
                        aria-controls="admin-settings-content"
                        class="shrink-0 rounded-lg px-3 py-2.5 text-left text-sm font-medium transition-colors"
                        :class="activeSection === section.key
                            ? 'bg-[#D8F3DC] text-[#1B4332]'
                            : 'text-gray-600 hover:bg-stone-50'"
                        @click="activeSection = section.key"
                    >
                        {{ section.label }}
                    </button>
                </nav>

                <section id="admin-settings-content" aria-live="polite" class="min-w-0 rounded-2xl border border-stone-200/80 bg-white p-5 sm:p-6">
                    <form v-if="activeSection === 'password'" class="space-y-5" @submit.prevent="savePassword">
                        <div>
                            <h2 class="text-lg font-semibold text-[#1B4332]">Change Password</h2>
                            <p class="mt-1 text-sm text-gray-600">Verify your current password before choosing a new one.</p>
                        </div>
                        <div class="grid gap-4 md:grid-cols-2">
                            <PasswordInput
                                v-model="password.current_password"
                                id="admin-current-password"
                                label="Current Password"
                                autocomplete="current-password"
                                :error="password.errors.current_password"
                            />
                            <PasswordInput
                                v-model="password.password"
                                id="admin-new-password"
                                label="New Password"
                                autocomplete="new-password"
                                :minlength="8"
                                :error="password.errors.password"
                            />
                            <PasswordInput
                                v-model="password.password_confirmation"
                                id="admin-confirm-password"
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

                    <form v-else-if="activeSection === 'policies'" class="space-y-6" @submit.prevent="savePolicies">
                        <div>
                            <h2 class="text-lg font-semibold text-[#1B4332]">Borrowing Policy</h2>
                            <p class="mt-1 text-sm text-gray-600">These policies affect new requests and future fine assessments only.</p>
                        </div>
                        <p v-if="Object.keys(policy.errors).length" role="alert" class="text-sm text-red-600">
                            {{ Object.values(policy.errors).join(' ') }}
                        </p>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label class="text-sm font-medium text-gray-700">
                                GCash Account Name
                                <input v-model="policy.library.gcash_account_name" maxlength="255" class="mt-1 w-full rounded-lg border border-stone-200 px-3 py-2 text-sm" />
                            </label>
                            <label class="text-sm font-medium text-gray-700">
                                GCash Account Number
                                <input v-model="policy.library.gcash_account_number" maxlength="255" class="mt-1 w-full rounded-lg border border-stone-200 px-3 py-2 text-sm" />
                            </label>
                        </div>
                        <div class="grid gap-4 md:grid-cols-3">
                            <label class="text-sm font-medium text-gray-700">
                                Maximum Borrowed Books
                                <input v-model.number="policy.circulation.borrowing_limit" type="number" min="1" max="100" required class="mt-1 w-full rounded-lg border border-stone-200 px-3 py-2 text-sm" />
                            </label>
                            <label class="text-sm font-medium text-gray-700">
                                Borrowing Duration (working days)
                                <input v-model.number="policy.circulation.borrowing_days" type="number" min="1" max="365" required class="mt-1 w-full rounded-lg border border-stone-200 px-3 py-2 text-sm" />
                            </label>
                            <label class="text-sm font-medium text-gray-700">
                                Overdue Fine per Book per Day (₱)
                                <input v-model.number="policy.circulation.overdue_rate" type="number" min="0" step="0.01" required class="mt-1 w-full rounded-lg border border-stone-200 px-3 py-2 text-sm" />
                            </label>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label class="text-sm font-medium text-gray-700">
                                Damaged Book Fine (₱)
                                <input v-model.number="policy.fine.damaged_book_fine" type="number" min="0" step="0.01" required class="mt-1 w-full rounded-lg border border-stone-200 px-3 py-2 text-sm" />
                            </label>
                            <label class="text-sm font-medium text-gray-700">
                                Destroyed Book Fine (₱)
                                <input v-model.number="policy.fine.destroyed_book_fine" type="number" min="0" step="0.01" required class="mt-1 w-full rounded-lg border border-stone-200 px-3 py-2 text-sm" />
                            </label>
                            <label class="text-sm font-medium text-gray-700">
                                Lost Book Fine (₱)
                                <input v-model.number="policy.fine.lost_book_fine" type="number" min="0" step="0.01" required class="mt-1 w-full rounded-lg border border-stone-200 px-3 py-2 text-sm" />
                            </label>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <ToggleSwitch v-model="policy.circulation.require_borrowing_approval" label="Require Borrowing Approval" />
                            <ToggleSwitch v-model="policy.circulation.require_return_confirmation" label="Require Return Confirmation" />
                            <ToggleSwitch v-model="policy.circulation.exclude_weekends" label="Exclude Weekends" />
                            <ToggleSwitch v-model="policy.circulation.block_unpaid_fines" label="Block Borrowing with Unpaid Fines" />
                        </div>
                        <div class="flex flex-wrap justify-end gap-2 border-t border-stone-100 pt-4">
                            <button type="button" :disabled="resetPoliciesForm.processing" class="mr-auto rounded-lg border border-stone-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-stone-50 disabled:opacity-50" @click="resetPolicies">
                                Reset to Default
                            </button>
                            <button type="button" :disabled="policy.processing" class="rounded-lg border border-stone-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-stone-50 disabled:opacity-50" @click="cancelPolicies">
                                Cancel
                            </button>
                            <button :disabled="policy.processing" class="rounded-lg bg-[#1B4332] px-4 py-2 text-sm font-semibold text-white hover:bg-[#40916C] disabled:opacity-50">
                                {{ policy.processing ? 'Saving…' : 'Save Changes' }}
                            </button>
                        </div>
                    </form>

                    <form v-else class="space-y-5" @submit.prevent="saveNotifications">
                        <div>
                            <h2 class="text-lg font-semibold text-[#1B4332]">System Notifications</h2>
                            <p class="mt-1 text-sm text-gray-600">Choose which operational events create administrator notifications.</p>
                        </div>
                        <p v-if="Object.keys(notifications.errors).length" role="alert" class="text-sm text-red-600">
                            {{ Object.values(notifications.errors).join(' ') }}
                        </p>
                        <div class="grid gap-x-8 gap-y-4 sm:grid-cols-2">
                            <ToggleSwitch
                                v-for="(label, key) in notificationLabels"
                                :key="key"
                                v-model="notifications.admin_notification_preferences[key]"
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
        </div>
        <ConfirmModal
            :open="policySaveConfirmOpen"
            title="Save borrowing and fine policies?"
            :description="`New policy: ${policy.circulation.borrowing_limit} books for ${policy.circulation.borrowing_days} days; overdue fine ${Number(policy.circulation.overdue_rate).toFixed(2)} PHP/day. Existing transactions will not be changed.`"
            confirm-label="Save Policies"
            variant="warning"
            :loading="policy.processing"
            :error="Object.values(policy.errors).join(' ')"
            @close="policySaveConfirmOpen = false"
            @confirm="confirmSavePolicies"
        />
        <ConfirmModal
            :open="passwordConfirmOpen"
            title="Change password?"
            description="Your current password will be replaced. Sign in again on other devices with the new password."
            confirm-label="Change Password"
            variant="warning"
            :loading="password.processing"
            :error="Object.values(password.errors).join(' ')"
            @close="passwordConfirmOpen = false"
            @confirm="confirmSavePassword"
        />
        <ConfirmModal
            :open="policyResetConfirmOpen"
            title="Reset policies?"
            description="Borrowing and fine policies will return to their defaults. Existing due dates and assessed fines will not change."
            confirm-label="Reset Policies"
            variant="warning"
            :loading="resetPoliciesForm.processing"
            :error="Object.values(resetPoliciesForm.errors).join(' ')"
            @close="policyResetConfirmOpen = false"
            @confirm="confirmResetPolicies"
        />
        <ConfirmModal
            :open="notificationResetConfirmOpen"
            title="Reset notifications?"
            description="All administrator notification preferences will be re-enabled."
            confirm-label="Reset Notifications"
            variant="warning"
            :loading="resetNotificationsForm.processing"
            :error="Object.values(resetNotificationsForm.errors).join(' ')"
            @close="notificationResetConfirmOpen = false"
            @confirm="confirmResetNotifications"
        />
    </AdminLayout>
</template>
