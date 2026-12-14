<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';

const props = defineProps({
    accountSettings: { type: Object, required: true },
    notificationPreferences: { type: Object, required: true },
});
const page = usePage();
const form = useForm({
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
const save = () => form.put('/borrower_dashboard/settings', { preserveScroll: true });
</script>

<template>
    <Head title="Settings" />

    <BorrowerLayout title="Settings">
        <div class="mx-auto max-w-3xl space-y-5">
            <p v-if="page.props.flash?.status" role="status" class="rounded-xl border border-[#40916C]/30 bg-white px-4 py-3 text-sm font-medium text-[#1B4332]">
                {{ page.props.flash.status }}
            </p>
            <section class="space-y-5 rounded-2xl border border-stone-200/80 bg-white p-5 shadow-xs sm:p-6">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#40916C]">Account Preferences</p>
                    <h2 class="mt-1 font-serif text-lg font-semibold text-[#1B4332]">Personal Settings</h2>
                </div>
                <form @submit.prevent="save" class="space-y-4">
                    <label class="flex items-center gap-3 text-sm">
                        <input v-model="form.compact_layout" type="checkbox" class="rounded border-stone-300 text-[#1B4332] focus:ring-[#40916C]" />
                        <span>Use compact page spacing</span>
                    </label>
                    <fieldset class="space-y-3">
                        <legend class="text-xs font-semibold uppercase tracking-wide text-gray-500">Notification Preferences</legend>
                        <label v-for="(label, key) in notificationLabels" :key="key" class="flex items-center gap-3 text-sm">
                            <input v-model="form.notifications[key]" type="checkbox" class="rounded border-stone-300 text-[#1B4332] focus:ring-[#40916C]" />
                            <span>{{ label }}</span>
                        </label>
                    </fieldset>
                    <p v-if="form.errors.notifications" role="alert" class="text-xs text-red-600">{{ form.errors.notifications }}</p>
                    <div class="flex justify-end border-t border-stone-100 pt-4">
                        <button :disabled="form.processing" type="submit" class="rounded-xl bg-[#1B4332] px-4 py-2 text-sm font-semibold text-white hover:bg-[#40916C] disabled:opacity-50">
                            Save Preferences
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </BorrowerLayout>
</template>
