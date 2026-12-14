<script setup>
import { ref } from 'vue';
import { Eye, EyeOff, KeyRound } from 'lucide-vue-next';

const props = defineProps({
    id: {
        type: String,
        required: true,
    },
    name: {
        type: String,
        default: '',
    },
    label: {
        type: String,
        required: true,
    },
    modelValue: {
        type: String,
        default: '',
    },
    placeholder: {
        type: String,
        default: 'Enter your access code',
    },
    autocomplete: {
        type: String,
        default: 'current-password',
    },
    preserveAutofill: {
        type: Boolean,
        default: false,
    },
    error: {
        type: String,
        default: '',
    },
    hint: {
        type: String,
        default: '',
    },
    required: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['update:modelValue']);

const visible = ref(false);
const inputElement = ref(null);

const syncValue = () => {
    const value = inputElement.value?.value ?? '';
    emit('update:modelValue', value);

    return value;
};

const prepareForSubmit = () => {
    const value = syncValue();

    if (inputElement.value) inputElement.value.type = 'password';
    visible.value = false;

    return value;
};

defineExpose({ prepareForSubmit });
</script>

<template>
    <div>
        <label :for="id" class="block text-sm font-medium text-[#1F2937] mb-1.5">
            {{ label }}
        </label>

        <div class="relative">
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#40916C]">
                <KeyRound class="h-4 w-4" />
            </div>

            <input
                ref="inputElement"
                :id="id"
                :name="name || id"
                :type="visible ? 'text' : 'password'"
                :value="preserveAutofill && !modelValue ? (inputElement?.value || '') : modelValue"
                :placeholder="placeholder"
                :autocomplete="autocomplete"
                :required="required"
                @input="syncValue"
                @change="syncValue"
                :class="[
                    'block w-full rounded-xl border bg-white pl-10 pr-11 py-2.5 text-sm text-[#1F2937] placeholder-gray-400 shadow-xs transition duration-150 focus:outline-none focus:ring-2',
                    error
                        ? 'border-red-400 focus:border-red-500 focus:ring-red-200'
                        : 'border-stone-200 focus:border-[#40916C] focus:ring-[#D8F3DC]',
                ]"
            />

            <button
                type="button"
                @click="visible = !visible"
                :aria-label="visible ? `Hide ${label}` : `Show ${label}`"
                :title="visible ? 'Hide access code' : 'Show access code'"
                class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-500 hover:text-[#1B4332] focus:outline-none transition-colors"
            >
                <EyeOff v-if="visible" class="h-4 w-4" />
                <Eye v-else class="h-4 w-4" />
            </button>
        </div>

        <p v-if="error" class="mt-1.5 text-xs font-medium text-red-600">
            {{ error }}
        </p>
        <p v-else-if="hint" class="mt-1.5 text-xs text-gray-500">
            {{ hint }}
        </p>
    </div>
</template>
