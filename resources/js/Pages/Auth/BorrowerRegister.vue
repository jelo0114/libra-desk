<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import AccessCodeInput from '@/Components/AccessCodeInput.vue';
import { ArrowLeft, Mail, User, UserCheck, UserPlus } from 'lucide-vue-next';

const showTermsSummary = ref(false);

const form = useForm({
    name: '',
    username: '',
    email: '',
    access_code: '',
    access_code_confirmation: '',
    terms: false,
});

const submit = () => {
    form.clearErrors();
    if (form.name.trim().length < 2) {
        form.setError('name', 'Enter your full name (at least 2 characters).');
        return;
    }
    if (!/^[a-zA-Z0-9._-]{3,50}$/.test(form.username.trim())) {
        form.setError('username', 'Username must be 3-50 characters using letters, numbers, dots, underscores, or hyphens.');
        return;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.trim())) {
        form.setError('email', 'Enter a valid email address.');
        return;
    }
    if (form.access_code.length < 8) {
        form.setError('access_code', 'Access code must contain at least 8 characters.');
        return;
    }
    if (form.access_code !== form.access_code_confirmation) {
        form.setError('access_code_confirmation', 'Access code and confirmation do not match.');
        return;
    }
    if (!form.terms) {
        form.setError('terms', 'You must accept the Terms and Conditions to create an account.');
        return;
    }

    form.post('/register', {
        onFinish: () => form.reset('access_code', 'access_code_confirmation'),
    });
};
</script>

<template>
    <Head title="Borrower Sign Up" />

    <AuthLayout portal="borrower">
        <div class="mb-6">
            <h1 class="font-serif text-2xl font-semibold tracking-tight text-[#1F2937]">
                Create Borrower Account
            </h1>
            <p class="mt-1.5 text-sm text-gray-600">
                Register to access Libra Desk borrower services.
            </p>
        </div>

        <form @submit.prevent="submit" class="space-y-4" novalidate>
            <!-- Full Name -->
            <div>
                <label for="name" class="block text-sm font-medium text-[#1F2937] mb-1.5">
                    Full Name
                </label>
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#40916C]">
                        <UserCheck class="h-4 w-4" />
                    </div>
                    <input
                        id="name"
                        v-model="form.name"
                        type="text"
                        autocomplete="name"
                        placeholder="e.g., Clara Oswald"
                        required
                        autofocus
                        :class="[
                            'block w-full rounded-xl border bg-white pl-10 pr-4 py-2.5 text-sm text-[#1F2937] placeholder-gray-400 shadow-xs transition duration-150 focus:outline-none focus:ring-2',
                            form.errors.name
                                ? 'border-red-400 focus:border-red-500 focus:ring-red-200'
                                : 'border-stone-200 focus:border-[#40916C] focus:ring-[#D8F3DC]',
                        ]"
                    />
                </div>
                <p v-if="form.errors.name" class="mt-1.5 text-xs font-medium text-red-600">
                    {{ form.errors.name }}
                </p>
            </div>

            <!-- Username -->
            <div>
                <label for="username" class="block text-sm font-medium text-[#1F2937] mb-1.5">
                    Username
                </label>
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#40916C]">
                        <User class="h-4 w-4" />
                    </div>
                    <input
                        id="username"
                        v-model="form.username"
                        type="text"
                        autocomplete="username"
                        placeholder="Choose a unique username"
                        required
                        :class="[
                            'block w-full rounded-xl border bg-white pl-10 pr-4 py-2.5 text-sm text-[#1F2937] placeholder-gray-400 shadow-xs transition duration-150 focus:outline-none focus:ring-2',
                            form.errors.username
                                ? 'border-red-400 focus:border-red-500 focus:ring-red-200'
                                : 'border-stone-200 focus:border-[#40916C] focus:ring-[#D8F3DC]',
                        ]"
                    />
                </div>
                <p v-if="form.errors.username" class="mt-1.5 text-xs font-medium text-red-600">
                    {{ form.errors.username }}
                </p>
                <p v-else class="mt-1 text-xs text-gray-500">
                    Letters, numbers, dots, underscores, or hyphens.
                </p>
            </div>

            <!-- Email Address -->
            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium text-[#1F2937]">
                    Email Address
                </label>
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#40916C]">
                        <Mail class="h-4 w-4" />
                    </div>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        autocomplete="email"
                        placeholder="you@example.com"
                        required
                        :class="[
                            'block w-full rounded-xl border bg-white py-2.5 pl-10 pr-4 text-sm text-[#1F2937] placeholder-gray-400 shadow-xs transition duration-150 focus:outline-none focus:ring-2',
                            form.errors.email
                                ? 'border-red-400 focus:border-red-500 focus:ring-red-200'
                                : 'border-stone-200 focus:border-[#40916C] focus:ring-[#D8F3DC]',
                        ]"
                    />
                </div>
                <p v-if="form.errors.email" class="mt-1.5 text-xs font-medium text-red-600">
                    {{ form.errors.email }}
                </p>
            </div>

            <!-- Password -->
            <AccessCodeInput
                id="access_code"
                v-model="form.access_code"
                label="Password"
                placeholder="Minimum 8 characters"
                autocomplete="new-password"
                hint="Must be at least 8 characters."
                :error="form.errors.access_code"
            />

            <!-- Confirm Password -->
            <AccessCodeInput
                id="access_code_confirmation"
                v-model="form.access_code_confirmation"
                label="Confirm Password"
                placeholder="Re-enter your password"
                autocomplete="new-password"
                :error="form.errors.access_code_confirmation"
            />

            <!-- Terms and Conditions -->
            <div class="pt-1">
                <label class="flex items-start gap-2.5 cursor-pointer select-none">
                    <input
                        id="terms"
                        v-model="form.terms"
                        type="checkbox"
                        class="mt-0.5 h-4 w-4 rounded border-stone-300 text-[#1B4332] accent-[#1B4332] focus:ring-[#40916C]"
                    />
                    <span class="text-xs leading-relaxed text-gray-600">
                        I agree to the Libra Desk
                        <button
                            type="button"
                            @click="showTermsSummary = !showTermsSummary"
                            class="font-semibold text-[#1B4332] underline decoration-[#40916C]/60 underline-offset-2 hover:text-[#40916C]"
                        >
                            Terms and Conditions
                        </button>
                        for borrower accounts.
                    </span>
                </label>

                <div
                    v-if="showTermsSummary"
                    class="mt-2.5 rounded-xl border border-[#40916C]/25 bg-[#F8F5EE] p-3 text-xs leading-relaxed text-gray-600"
                >
                    Borrowers agree to keep their password confidential, provide accurate account details, and follow Libra Desk borrowing policies.
                </div>

                <p v-if="form.errors.terms" class="mt-1.5 text-xs font-medium text-red-600">
                    {{ form.errors.terms }}
                </p>
            </div>

            <!-- Create Account Button -->
            <button
                type="submit"
                :disabled="form.processing"
                class="mt-2 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#1B4332] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition duration-150 hover:bg-[#40916C] focus:outline-none focus:ring-2 focus:ring-[#40916C] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
            >
                <UserPlus class="h-4 w-4" />
                <span>{{ form.processing ? 'Creating Account...' : 'Create Account' }}</span>
            </button>
        </form>

        <!-- Back to Login -->
        <div class="mt-6 border-t border-stone-100 pt-5 text-center">
            <Link
                href="/login"
                class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#1B4332] hover:text-[#40916C] transition-colors"
            >
                <ArrowLeft class="h-4 w-4" />
                <span>Back to Login</span>
            </Link>
        </div>
    </AuthLayout>
</template>
