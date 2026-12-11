<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import AccessCodeInput from '@/Components/AccessCodeInput.vue';
import { AlertCircle, ArrowRight, CheckCircle2, LogIn, Shield, User } from 'lucide-vue-next';

defineProps({
    status: {
        type: String,
        default: null,
    },
});

const form = useForm({
    username: '',
    access_code: '',
    remember: false,
});

const submit = () => {
    form.post('/login', {
        onFinish: () => form.reset('access_code'),
    });
};
</script>

<template>
    <Head title="Borrower Login" />

    <AuthLayout portal="borrower">
        <div class="mb-6">
            <h1 class="font-serif text-2xl font-semibold tracking-tight text-[#1F2937]">
                Welcome Back
            </h1>
            <p class="mt-1.5 text-sm text-gray-600">
                Sign in to your borrower account to continue.
            </p>
        </div>

        <!-- Flash Success Banner -->
        <div
            v-if="status"
            role="status"
            class="mb-5 flex items-start gap-2.5 rounded-xl border border-[#40916C]/30 bg-[#D8F3DC]/60 px-4 py-3 text-sm text-[#1B4332]"
        >
            <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-[#1B4332]" />
            <span>{{ status }}</span>
        </div>

        <!-- Authentication Error Banner -->
        <div
            v-if="form.errors.username || form.errors.access_code"
            role="alert"
            class="mb-5 flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
        >
            <AlertCircle class="mt-0.5 h-4 w-4 shrink-0 text-red-600" />
            <span>{{ form.errors.username || form.errors.access_code }}</span>
        </div>

        <form @submit.prevent="submit" class="space-y-5" novalidate>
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
                        placeholder="Enter your username"
                        required
                        autofocus
                        :class="[
                            'block w-full rounded-xl border bg-white pl-10 pr-4 py-2.5 text-sm text-[#1F2937] placeholder-gray-400 shadow-xs transition duration-150 focus:outline-none focus:ring-2',
                            form.errors.username
                                ? 'border-red-400 focus:border-red-500 focus:ring-red-200'
                                : 'border-stone-200 focus:border-[#40916C] focus:ring-[#D8F3DC]',
                        ]"
                    />
                </div>
            </div>

            <!-- Access Code -->
            <AccessCodeInput
                id="access_code"
                v-model="form.access_code"
                label="Access Code"
                placeholder="Enter your access code"
                autocomplete="current-password"
                :error="form.errors.access_code"
            />

            <!-- Remember Me -->
            <div class="flex items-center justify-between">
                <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        class="h-4 w-4 rounded border-stone-300 text-[#1B4332] accent-[#1B4332] focus:ring-[#40916C]"
                    />
                    <span class="text-sm text-gray-600">Remember Me</span>
                </label>
            </div>

            <!-- Submit Button -->
            <button
                type="submit"
                :disabled="form.processing"
                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#1B4332] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition duration-150 hover:bg-[#40916C] focus:outline-none focus:ring-2 focus:ring-[#40916C] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
            >
                <LogIn class="h-4 w-4" />
                <span>{{ form.processing ? 'Signing in...' : 'Login' }}</span>
            </button>
        </form>

        <!-- Navigation Links -->
        <div class="mt-6 border-t border-stone-100 pt-5 text-sm">
            <div class="flex items-center justify-between text-gray-600">
                <span>New to Libra Desk?</span>
                <Link
                    href="/register"
                    class="inline-flex items-center gap-1 font-semibold text-[#1B4332] hover:text-[#40916C] transition-colors"
                >
                    <span>Sign Up</span>
                    <ArrowRight class="h-3.5 w-3.5" />
                </Link>
            </div>
        </div>
    </AuthLayout>
</template>
