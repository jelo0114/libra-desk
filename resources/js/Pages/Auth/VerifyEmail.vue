<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import { ArrowLeft, CheckCircle2, LoaderCircle, Mail, RefreshCw } from 'lucide-vue-next';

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

    <AuthLayout portal="borrower">
        <div class="mb-6 text-center">
            <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-[#D8F3DC] text-[#1B4332]">
                <Mail class="h-6 w-6" />
            </div>
            <h1 class="font-serif text-2xl font-semibold tracking-tight text-[#1F2937]">
                Verify Your Email
            </h1>
            <p v-if="!statusIsError" class="mt-2 text-sm leading-6 text-gray-600">
                We've sent a 6-digit verification code to your email address.
            </p>
            <p v-else class="mt-2 text-sm leading-6 text-gray-600">
                Use Resend Verification Code below to try again.
            </p>
            <p class="mt-1 text-sm font-semibold text-[#1B4332]">{{ email }}</p>
        </div>

        <div
            v-if="displayStatus"
            :class="[
                'mb-5 flex items-start gap-2.5 rounded-xl border px-4 py-3 text-sm',
                statusIsError
                    ? 'border-red-200 bg-red-50 text-red-700'
                    : 'border-[#40916C]/30 bg-[#D8F3DC]/60 text-[#1B4332]',
            ]"
            :role="statusIsError ? 'alert' : 'status'"
        >
            <CheckCircle2 v-if="!statusIsError" class="mt-0.5 h-4 w-4 shrink-0" />
            <span>{{ statusText }}</span>
        </div>

        <form @submit.prevent="verifyAccount" class="space-y-5">
            <fieldset>
                <legend class="mb-3 block text-center text-sm font-medium text-[#1F2937]">
                    Enter your verification code
                </legend>
                <div class="flex justify-center gap-2 sm:gap-3" @paste="onPaste">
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
                        class="h-12 w-10 rounded-xl border border-stone-200 bg-white text-center text-xl font-semibold text-[#1B4332] shadow-xs outline-none transition focus:border-[#40916C] focus:ring-2 focus:ring-[#D8F3DC] sm:h-14 sm:w-12"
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
                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#1B4332] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#40916C] disabled:cursor-not-allowed disabled:opacity-60"
            >
                <LoaderCircle v-if="verificationForm.processing" class="h-4 w-4 animate-spin" />
                <CheckCircle2 v-else class="h-4 w-4" />
                {{ verificationForm.processing ? 'Verifying...' : 'Verify Account' }}
            </button>
        </form>

        <div class="mt-5 border-t border-stone-100 pt-5 text-center">
            <p v-if="resendSeconds > 0" class="mb-3 text-xs text-gray-500" role="timer" aria-live="polite">
                You can request another code in {{ resendSeconds }} seconds.
            </p>
            <p v-else class="mb-3 text-xs text-gray-500">
                You can request another code now.
            </p>
            <p v-if="resendError" role="alert" class="mb-3 text-xs font-medium text-red-600">
                {{ resendError }}
            </p>
            <button
                type="button"
                :disabled="resendSeconds > 0 || resendForm.processing"
                class="inline-flex items-center gap-2 text-sm font-semibold text-[#1B4332] hover:text-[#40916C] disabled:cursor-not-allowed disabled:opacity-50"
                @click="resendCode"
            >
                <LoaderCircle v-if="resendForm.processing" class="h-4 w-4 animate-spin" />
                <RefreshCw v-else class="h-4 w-4" />
                {{ resendForm.processing ? 'Sending...' : 'Resend Verification Code' }}
            </button>
        </div>

        <div class="mt-4 text-center">
            <button
                v-if="!changeEmailOpen"
                type="button"
                class="text-sm font-medium text-gray-600 underline decoration-stone-300 underline-offset-4 hover:text-[#1B4332]"
                @click="changeEmailOpen = true"
            >
                Change Email
            </button>
            <form v-else @submit.prevent="changeEmail" class="mt-4 space-y-3 text-left">
                <label for="change-email" class="block text-sm font-medium text-[#1F2937]">
                    New email address
                </label>
                <input
                    id="change-email"
                    v-model="changeEmailForm.email"
                    type="email"
                    autocomplete="email"
                    required
                    class="block w-full rounded-xl border border-stone-200 bg-white px-4 py-2.5 text-sm outline-none focus:border-[#40916C] focus:ring-2 focus:ring-[#D8F3DC]"
                />
                <p v-if="changeEmailForm.errors.email" role="alert" class="text-xs font-medium text-red-600">
                    {{ changeEmailForm.errors.email }}
                </p>
                <div class="flex gap-2">
                    <button
                        type="submit"
                        :disabled="changeEmailForm.processing"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#1B4332] px-3 py-2.5 text-sm font-semibold text-white disabled:opacity-60"
                    >
                        <LoaderCircle v-if="changeEmailForm.processing" class="h-4 w-4 animate-spin" />
                        {{ changeEmailForm.processing ? 'Sending...' : 'Update Email and Send Code' }}
                    </button>
                    <button
                        type="button"
                        :disabled="changeEmailForm.processing"
                        class="rounded-xl border border-stone-200 px-3 py-2.5 text-sm font-semibold text-gray-600 disabled:opacity-60"
                        @click="changeEmailOpen = false"
                    >
                        Cancel
                    </button>
                </div>
            </form>
        </div>

        <div class="mt-6 border-t border-stone-100 pt-5 text-center">
            <Link
                href="/login"
                class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#1B4332] hover:text-[#40916C]"
            >
                <ArrowLeft class="h-4 w-4" />
                Back to Login
            </Link>
        </div>
    </AuthLayout>
</template>
