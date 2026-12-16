<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import AccessCodeInput from '@/Components/AccessCodeInput.vue';
import { LogOut, ShieldCheck } from 'lucide-vue-next';

const form = useForm({
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.clearErrors();

    if (form.password.length < 8) {
        form.setError('password', 'Your new password must be at least 8 characters.');
        return;
    }

    if (form.password === 'libradeskborrower01!') {
        form.setError('password', 'Your new password cannot be the default reset password.');
        return;
    }

    if (!form.password_confirmation) {
        form.setError('password_confirmation', 'Please confirm your new password.');
        return;
    }

    if (form.password !== form.password_confirmation) {
        form.setError('password_confirmation', 'The confirmation password does not match.');
        return;
    }

    form.post('/force-password-change', {
        onFinish: () => form.reset(),
    });
};

const logout = () => router.post('/logout');
</script>

<template>
    <Head title="Change Password" />

    <AuthLayout portal="borrower">
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4 backdrop-blur-[1px]">
            <section
                role="dialog"
                aria-modal="true"
                aria-labelledby="change-password-title"
                class="w-full max-w-md rounded-2xl border border-stone-200 bg-white p-5 shadow-2xl sm:p-6"
            >
                <div class="mb-6">
                    <h1 id="change-password-title" class="font-serif text-2xl font-semibold tracking-tight text-[#1F2937]">
                        Change Password
                    </h1>
                    <p class="mt-1.5 text-sm text-gray-600">
                        Your password was reset by an administrator. Create a new password to continue.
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
                        label="Confirm Password"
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

                <button
                    type="button"
                    @click="logout"
                    class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-stone-200 px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-stone-50"
                >
                    <LogOut class="h-4 w-4" />
                    Log Out
                </button>
            </section>
        </div>
    </AuthLayout>
</template>
