<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import loginLogo from '../../../../image/Magellan Logo.png';
import { ArrowLeft, CheckCircle2, LoaderCircle, Mail, RefreshCw, ShieldCheck } from 'lucide-vue-next';

const props = defineProps({
    email: { type: String, required: true },
    status: { type: String, default: '' },
    resendAvailableIn: { type: Number, default: 0 },
    errors: { type: Object, default: () => ({}) },
});

const digits = ref(['', '', '', '', '', '']);
const codeInputs = ref([]);
const resendSeconds = ref(props.resendAvailableIn);
const changeEmailOpen = ref(false);
let countdownTimer = null;

const verificationForm = useForm({ code: '' });
const resendForm = useForm({});
const changeEmailForm = useForm({ email: '' });
const codeError = computed(() => verificationForm.errors.code || props.errors.code || '');
const resendError = computed(() => resendForm.errors.resend || props.errors.resend || '');
const statusText = computed(() => typeof props.status === 'string' ? props.status : '');
const statusIsError = computed(() => statusText.value.toLowerCase().includes("couldn't send"));
const displayStatus = computed(() =>
    statusText.value
    && statusText.value !== "We've sent a 6-digit verification code to your email address."
);

const syncCode = () => {
    verificationForm.code = digits.value.join('');
    verificationForm.clearErrors('code');
};

const focusInput = (index) => {
    codeInputs.value[index]?.focus();
    codeInputs.value[index]?.select();
};

const setCodeInput = (element, index) => {
    if (element) codeInputs.value[index] = element;
};

const distributeCode = (value, startAt = 0) => {
    const characters = value.replace(/\D/g, '').slice(0, 6);
    if (!characters) return;

    digits.value = ['', '', '', '', '', ''];
    [...characters].forEach((character, offset) => {
        if (startAt + offset < digits.value.length) {
            digits.value[startAt + offset] = character;
        }
    });
    syncCode();
    focusInput(Math.min(startAt + characters.length, digits.value.length - 1));
};

const onInput = (event, index) => {
    const value = event.target.value.replace(/\D/g, '');
    if (value.length > 1) {
        distributeCode(value, index);
        return;
    }

    digits.value[index] = value;
    syncCode();
    if (value && index < digits.value.length - 1) focusInput(index + 1);
};

const onPaste = (event) => {
    const pasted = event.clipboardData?.getData('text') || '';
    if (!/\d/.test(pasted)) return;

    event.preventDefault();
    distributeCode(pasted);
};

const onKeydown = (event, index) => {
    if (event.key === 'Backspace' && !digits.value[index] && index > 0) {
        focusInput(index - 1);
    } else if (event.key === 'ArrowLeft' && index > 0) {
        focusInput(index - 1);
    } else if (event.key === 'ArrowRight' && index < digits.value.length - 1) {
        focusInput(index + 1);
    }
};

const startCountdown = (seconds) => {
    if (countdownTimer !== null) window.clearInterval(countdownTimer);
    countdownTimer = null;
    resendSeconds.value = Math.max(0, Number(seconds) || 0);

    if (resendSeconds.value === 0) return;

    countdownTimer = window.setInterval(() => {
        if (resendSeconds.value <= 1) {
            resendSeconds.value = 0;
            window.clearInterval(countdownTimer);
            countdownTimer = null;
            return;
        }

        resendSeconds.value -= 1;
    }, 1000);
};

watch(() => props.resendAvailableIn, startCountdown);

onMounted(() => {
    startCountdown(props.resendAvailableIn);
    focusInput(0);
});

onBeforeUnmount(() => {
    if (countdownTimer !== null) window.clearInterval(countdownTimer);
});

const verifyAccount = () => {
    syncCode();
    verificationForm.post('/verify-email', {
        preserveScroll: true,
        onError: () => focusInput(0),
    });
};

const resendCode = () => {
    if (resendSeconds.value > 0 || resendForm.processing) return;

    resendForm.clearErrors();
    resendForm.post('/verify-email/resend', {
        preserveScroll: true,
        onSuccess: () => {
            digits.value = ['', '', '', '', '', ''];
            verificationForm.reset();
            focusInput(0);
        },
    });
};

const changeEmail = () => {
    if (changeEmailForm.processing) return;

    changeEmailForm.post('/verify-email/change-email', {
        preserveScroll: true,
        onSuccess: () => {
            changeEmailOpen.value = false;
            changeEmailForm.reset();
            digits.value = ['', '', '', '', '', ''];
            verificationForm.reset();
            focusInput(0);
        },
    });
};
</script>

<template>
    <Head title="Verify Your Email" />

    <main class="flex min-h-screen items-center justify-center bg-slate-100 px-4 py-8 font-sans sm:px-6">
        <section class="w-full max-w-[460px] rounded-2xl border border-slate-200 bg-white px-5 py-7 shadow-[0_18px_50px_-24px_rgba(15,23,42,0.28)] sm:px-9 sm:py-9">
            <header class="mb-8 flex items-center justify-center gap-3 border-b border-slate-100 pb-6">
                <span class="flex h-12 shrink-0 items-center rounded-md bg-[#173A64] px-2.5">
                    <img
                        :src="loginLogo"
                        alt="Magellan Solutions"
                        class="block h-8 w-auto max-w-[144px] object-contain"
                    />
                </span>
                <span class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">LibraDesk</span>
            </header>

            <div class="mb-7 text-center">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-[1.7rem]">
                    Verify Your Email Address
                </h1>
                <p class="mt-3 text-sm leading-6 text-slate-600">
                    We've sent a verification code to your registered email address. Please enter the code below to verify your account.
                </p>
            </div>

            <div class="mb-6 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3.5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Verification email</p>
                <p class="mt-1.5 flex min-w-0 items-center justify-center gap-2 text-sm font-semibold text-slate-800">
                    <Mail class="h-4 w-4 shrink-0 text-slate-500" />
                    <span class="truncate">{{ email }}</span>
                </p>
            </div>

            <div
                v-if="displayStatus"
                :class="[
                    'mb-5 flex items-start gap-2.5 rounded-xl border px-4 py-3 text-sm leading-5',
                    statusIsError
                        ? 'border-red-200 bg-red-50 text-red-700'
                        : 'border-blue-200 bg-blue-50 text-blue-800',
                ]"
                :role="statusIsError ? 'alert' : 'status'"
            >
                <CheckCircle2 v-if="!statusIsError" class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ statusText }}</span>
            </div>

            <form @submit.prevent="verifyAccount" class="space-y-5">
                <fieldset>
                    <legend class="mb-3 block text-center text-sm font-semibold text-slate-800">
                        Enter your 6-digit code
                    </legend>
                    <div class="mx-auto grid max-w-[360px] grid-cols-6 gap-2 sm:gap-3" @paste="onPaste">
                        <input
                            v-for="(_, index) in digits"
                            :key="index"
                            :ref="(element) => setCodeInput(element, index)"
                            :value="digits[index]"
                            :aria-label="`Verification digit ${index + 1}`"
                            type="text"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            maxlength="1"
                            pattern="[0-9]*"
                            class="h-12 min-w-0 rounded-lg border border-slate-300 bg-white text-center text-xl font-semibold text-slate-900 outline-none transition duration-150 focus:border-[#2563EB] focus:ring-4 focus:ring-blue-100 sm:h-14"
                            @input="onInput($event, index)"
                            @keydown="onKeydown($event, index)"
                        />
                    </div>
                    <p v-if="codeError" role="alert" class="mt-3 text-center text-xs font-medium text-red-600">
                        {{ codeError }}
                    </p>
                </fieldset>

                <button
                    type="submit"
                    :disabled="verificationForm.processing || verificationForm.code.length !== 6"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#2563EB] px-4 py-3 text-sm font-semibold text-white shadow-sm transition duration-150 hover:bg-[#1D4ED8] focus:outline-none focus:ring-4 focus:ring-blue-100 disabled:cursor-not-allowed disabled:opacity-55"
                >
                    <LoaderCircle v-if="verificationForm.processing" class="h-4 w-4 animate-spin" />
                    {{ verificationForm.processing ? 'Verifying...' : 'Verify Email' }}
                </button>
            </form>

            <div class="mt-6 border-t border-slate-100 pt-5 text-center">
                <p class="text-sm text-slate-600">Didn't receive the code?</p>
                <p v-if="resendSeconds > 0" class="mt-1 text-xs text-slate-500" role="timer" aria-live="polite">
                    Resend available in {{ resendSeconds }} seconds
                </p>
                <button
                    type="button"
                    :disabled="resendSeconds > 0 || resendForm.processing"
                    class="mt-2 inline-flex items-center gap-2 text-sm font-semibold text-[#2563EB] transition hover:text-[#1D4ED8] disabled:cursor-not-allowed disabled:text-slate-400"
                    @click="resendCode"
                >
                    <LoaderCircle v-if="resendForm.processing" class="h-4 w-4 animate-spin" />
                    <RefreshCw v-else class="h-4 w-4" />
                    {{ resendForm.processing ? 'Sending...' : 'Resend Code' }}
                </button>
                <p v-if="resendError" role="alert" class="mt-2 text-xs font-medium text-red-600">
                    {{ resendError }}
                </p>
            </div>

            <div class="mt-5 text-center">
                <button
                    v-if="!changeEmailOpen"
                    type="button"
                    class="text-xs font-medium text-slate-500 underline decoration-slate-300 underline-offset-4 transition hover:text-slate-800"
                    @click="changeEmailOpen = true"
                >
                    Change email address
                </button>
                <form v-else @submit.prevent="changeEmail" class="mt-4 space-y-3 text-left">
                    <label for="change-email" class="block text-sm font-semibold text-slate-700">
                        New email address
                    </label>
                    <input
                        id="change-email"
                        v-model="changeEmailForm.email"
                        type="email"
                        autocomplete="email"
                        required
                        class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 outline-none transition focus:border-[#2563EB] focus:ring-4 focus:ring-blue-100"
                    />
                    <p v-if="changeEmailForm.errors.email" role="alert" class="text-xs font-medium text-red-600">
                        {{ changeEmailForm.errors.email }}
                    </p>
                    <div class="flex gap-2">
                        <button
                            type="submit"
                            :disabled="changeEmailForm.processing"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#2563EB] px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1D4ED8] disabled:opacity-60"
                        >
                            <LoaderCircle v-if="changeEmailForm.processing" class="h-4 w-4 animate-spin" />
                            {{ changeEmailForm.processing ? 'Sending...' : 'Update Email' }}
                        </button>
                        <button
                            type="button"
                            :disabled="changeEmailForm.processing"
                            class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-60"
                            @click="changeEmailOpen = false"
                        >
                            Cancel
                        </button>
                    </div>
                </form>
            </div>

            <div class="mt-7 flex items-center justify-center gap-2 border-t border-slate-100 pt-5 text-center">
                <ShieldCheck class="h-4 w-4 shrink-0 text-slate-400" />
                <p class="text-xs text-slate-500">Never share your verification code with anyone.</p>
            </div>

            <div class="mt-4 text-center">
                <Link
                    href="/login"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 transition hover:text-slate-800"
                >
                    <ArrowLeft class="h-3.5 w-3.5" />
                    Back to Login
                </Link>
            </div>
        </section>
    </main>
</template>
