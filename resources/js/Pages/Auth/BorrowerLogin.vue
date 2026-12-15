<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import AccessCodeInput from '@/Components/AccessCodeInput.vue';
import { useRememberedLogin } from '@/Composables/useRememberedLogin';
import { AlertCircle, ArrowRight, CheckCircle2, LogIn, User } from 'lucide-vue-next';

const props = defineProps({
    status: {
        type: String,
        default: null,
    },
    lockout: {
        type: Object,
        default: null,
    },
    verificationResendAvailable: {
        type: Boolean,
        default: false,
    },
    errors: {
        type: Object,
        default: () => ({}),
    },
    csrfToken: {
        type: String,
        required: true,
    },
    oldUsername: {
        type: String,
        default: '',
    },
});

const form = useForm({
    username: '',
    access_code: '',
    remember: false,
});

const { onRememberChange } = useRememberedLogin(form);
const lockoutSeconds = ref(0);
const pageErrors = ref({ ...props.errors });
const usernameInput = ref(null);
const passwordInput = ref(null);
const isSubmitting = ref(false);
let lockoutTimer = null;

const isLocked = computed(() => lockoutSeconds.value > 0 && (
    props.lockout?.scope === 'ip'
    || form.username.trim().toLowerCase() === String(props.lockout?.username || '').trim().toLowerCase()
));
const countdownText = computed(() =>
    `${String(Math.floor(lockoutSeconds.value / 60)).padStart(2, '0')}:${String(lockoutSeconds.value % 60).padStart(2, '0')}`
);
const loginError = computed(() => {
    if (isLocked.value) {
        if (lockoutSeconds.value === 60 && pageErrors.value.username?.startsWith('Too many failed login attempts')) {
            return pageErrors.value.username;
        }

        return `Login temporarily locked. Please try again in ${countdownText.value}.`;
    }

    return pageErrors.value.username || pageErrors.value.access_code || '';
});

const setLockoutCountdown = (lockout) => {
    if (lockoutTimer) window.clearInterval(lockoutTimer);
    lockoutTimer = null;
    lockoutSeconds.value = Math.max(0, Number(lockout?.seconds || 0));

    if (lockoutSeconds.value === 0) return;

    lockoutTimer = window.setInterval(() => {
        if (lockoutSeconds.value <= 1) {
            lockoutSeconds.value = 0;
            window.clearInterval(lockoutTimer);
            lockoutTimer = null;
            delete pageErrors.value.username;
            return;
        }

        lockoutSeconds.value -= 1;
    }, 1000);
};

watch(() => props.lockout, setLockoutCountdown, { immediate: true });

onMounted(() => {
    if (props.oldUsername) form.username = props.oldUsername;
    if (props.lockout?.username) form.username = props.lockout.username;
});

onBeforeUnmount(() => {
    if (lockoutTimer) window.clearInterval(lockoutTimer);
});

const clearUsernameError = () => {
    delete pageErrors.value.username;
};

const updateAccessCode = (value) => {
    form.access_code = value;
    delete pageErrors.value.access_code;
};

const submit = (event) => {
    if (isSubmitting.value || isLocked.value) {
        event.preventDefault();
        return;
    }

    form.username = usernameInput.value?.value ?? form.username;
    form.access_code = passwordInput.value?.prepareForSubmit() ?? form.access_code;
    isSubmitting.value = true;
};
</script>

<template>
    <Head title="Login" />

    <AuthLayout portal="borrower">
        <div class="mb-6">
            <h1 class="font-serif text-2xl font-semibold tracking-tight text-[#1F2937]">
                Welcome Back
            </h1>
            <p class="mt-1.5 text-sm text-gray-600">
                Sign in to your account to continue.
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
            v-if="loginError"
            role="alert"
            class="mb-5 flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
        >
            <AlertCircle class="mt-0.5 h-4 w-4 shrink-0 text-red-600" />
            <span>{{ loginError }}</span>
        </div>
        <div
            v-if="verificationResendAvailable"
            class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"
        >
            <p>Need a new verification code?</p>
            <Link
                href="/verify-email"
                class="mt-2 inline-flex font-semibold text-[#1B4332] underline underline-offset-2 hover:text-[#40916C]"
            >
                Resend verification code
            </Link>
        </div>

        <form
            action="/login"
            method="post"
            @submit="submit"
            class="space-y-5"
            autocomplete="on"
        >
            <input type="hidden" name="_token" :value="csrfToken" />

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
                        ref="usernameInput"
                        id="username"
                        name="username"
                        v-model="form.username"
                        type="text"
                        autocomplete="username"
                        @input="clearUsernameError"
                        placeholder="Enter your username"
                        required
                        autofocus
                        :class="[
                            'block w-full rounded-xl border bg-white pl-10 pr-4 py-2.5 text-sm text-[#1F2937] placeholder-gray-400 shadow-xs transition duration-150 focus:outline-none focus:ring-2',
                            pageErrors.username
                                ? 'border-red-400 focus:border-red-500 focus:ring-red-200'
                                : 'border-stone-200 focus:border-[#40916C] focus:ring-[#D8F3DC]',
                        ]"
                    />
                </div>
                <p v-if="pageErrors.username && !isLocked" class="mt-1.5 text-xs font-medium text-red-600">
                    {{ pageErrors.username }}
                </p>
            </div>

            <!-- Access Code -->
            <AccessCodeInput
                ref="passwordInput"
                id="password"
                name="password"
                :model-value="form.access_code"
                @update:model-value="updateAccessCode"
                label="Access Code"
                placeholder="Enter your access code"
                autocomplete="current-password"
                preserve-autofill
                :error="pageErrors.access_code"
            />

            <!-- Remember Me -->
            <div class="flex items-center justify-between">
                <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                    <input
                        v-model="form.remember"
                        name="remember"
                        type="checkbox"
                        value="1"
                        @change="onRememberChange"
                        class="h-4 w-4 rounded border-stone-300 text-[#1B4332] accent-[#1B4332] focus:ring-[#40916C]"
                    />
                    <span class="text-sm text-gray-600">Remember Me</span>
                </label>
            </div>
            <p v-if="isLocked" role="timer" aria-live="polite" class="text-center text-xs font-semibold text-red-700">
                Time remaining: {{ countdownText }}
            </p>

            <!-- Submit Button -->
            <button
                type="submit"
                :disabled="isSubmitting || isLocked"
                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#1B4332] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition duration-150 hover:bg-[#40916C] focus:outline-none focus:ring-2 focus:ring-[#40916C] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
            >
                <LogIn class="h-4 w-4" />
                <span>{{ isSubmitting ? 'Signing in...' : (isLocked ? `Try again in ${countdownText}` : 'Login') }}</span>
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
