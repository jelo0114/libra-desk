<script setup>
import { ref } from 'vue';
import { Eye, EyeOff } from 'lucide-vue-next';

const props = defineProps({
    modelValue: { type: String, default: '' },
    id: { type: String, required: true },
    label: { type: String, required: true },
    autocomplete: { type: String, default: 'current-password' },
    error: { type: String, default: '' },
    minlength: { type: Number, default: 0 },
});

const emit = defineEmits(['update:modelValue']);
const visible = ref(false);
</script>

<template>
    <div>
        <label :for="id" class="block text-xs font-medium text-gray-700">{{ label }}</label>
        <div class="relative mt-1">
            <input
                :id="id"
                :value="modelValue"
                :type="visible ? 'text' : 'password'"
                :autocomplete="autocomplete"
                :minlength="minlength || undefined"
                required
                class="w-full rounded-xl border border-stone-200 px-3 py-2 pr-11 text-sm"
                @input="emit('update:modelValue', $event.target.value)"
            />
            <button
                type="button"
                class="absolute inset-y-0 right-0 inline-flex items-center px-3 text-gray-500 hover:text-[#1B4332] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#40916C]"
                :aria-label="visible ? `Hide ${label.toLowerCase()}` : `Show ${label.toLowerCase()}`"
                :aria-pressed="visible"
                @click="visible = !visible"
            >
                <EyeOff v-if="visible" aria-hidden="true" class="h-4 w-4" />
                <Eye v-else aria-hidden="true" class="h-4 w-4" />
            </button>
        </div>
        <p v-if="error" role="alert" class="mt-1 text-xs text-red-600">{{ error }}</p>
    </div>
</template>
