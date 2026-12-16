<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import AccessCodeInput from '@/Components/AccessCodeInput.vue';
import { ShieldCheck } from 'lucide-vue-next';

const form = useForm({
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post('/force-password-change', {
        onFinish: () => form.reset(),
    });
};
</script>

<template>
    <Head title="Create New Password" />

    <AuthLayout portal="borrower">
        <div class="mb-6">
            <h1 class="font-serif text-2xl font-semibold tracking-tight text-[#1F2937]">
                Create New Password
            </h1>
            <p class="mt-1.5 text-sm text-gray-600">
                Your password was reset by an administrator. Please create a new password (not the default one) before continuing.
            </p>
        </div>

        <form @submit.prevent="submit" class="space-y-5" novalidate>
            <AccessCodeInput
                id="password"
                v-model="form.password"
                label="New Password"
                placeholder="Minimum 8 characters"
                autocomplete="new-password"
                :error="form.errors.password"
            />

            <AccessCodeInput
                id="password_confirmation"
                v-model="form.password_confirmation"
                label="Confirm New Password"
                placeholder="Re-enter your new password"
                autocomplete="new-password"
                :error="form.errors.password_confirmation"
            />

            <button
                type="submit"
                :disabled="form.processing"
                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#1B4332] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#40916C] disabled:opacity-60"
            >
                <ShieldCheck class="h-4 w-4" />
                <span>{{ form.processing ? 'Updating...' : 'Save New Password' }}</span>
            </button>
        </form>
    </AuthLayout>
</template>
