<script setup>
import { reactive, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import { pushToast, useBorrowerPrototype } from '@/Stores/borrowerPrototypeStore';

defineProps({ prototypeMode: { type: Boolean, default: false } });

const { state, updateProfile } = useBorrowerPrototype();

const profileForm = reactive({
    name: state.borrowerProfile.name,
    email: state.borrowerProfile.email,
    contactNumber: state.borrowerProfile.contactNumber,
    address: state.borrowerProfile.address,
});
const profileError = ref('');

const passwordForm = reactive({
    currentCode: '',
    newCode: '',
    confirmCode: '',
});
const passwordError = ref('');

const saveProfile = () => {
    if (!profileForm.name.trim() || !profileForm.email.trim()) {
        profileError.value = 'Full name and email address are required.';
        return;
    }
    profileError.value = '';
    updateProfile(profileForm);
};

const savePassword = () => {
    if (!passwordForm.currentCode || passwordForm.newCode.length < 8) {
        passwordError.value = 'New access code must be at least 8 characters.';
        return;
    }
    if (passwordForm.newCode !== passwordForm.confirmCode) {
        passwordError.value = 'New access code and confirmation do not match.';
        return;
    }
    passwordError.value = '';
    passwordForm.currentCode = '';
    passwordForm.newCode = '';
    passwordForm.confirmCode = '';
    pushToast('Access code change simulated (no database modified).', 'success');
};
</script>

<template>
    <Head title="Borrower Profile" />

    <BorrowerLayout title="Profile" :prototype-mode="prototypeMode">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Profile Summary Card -->
            <section class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-xs space-y-4">
                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-[#1B4332] font-serif text-xl font-semibold text-[#D8F3DC]">
                        {{ state.borrowerProfile.name.slice(0, 2).toUpperCase() }}
                    </div>
                    <div>
                        <h2 class="font-serif text-lg font-semibold text-[#1F2937]">{{ state.borrowerProfile.name }}</h2>
                        <p class="text-xs text-gray-500">{{ state.borrowerProfile.borrowerId }}</p>
                        <div class="mt-1">
                            <StatusBadge :status="state.borrowerProfile.status" />
                        </div>
                    </div>
                </div>

                <dl class="space-y-2.5 border-t border-stone-100 pt-4 text-xs">
                    <div>
                        <dt class="text-gray-500">Email Address</dt>
                        <dd class="font-medium text-[#1F2937]">{{ state.borrowerProfile.email }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Contact Number</dt>
                        <dd class="font-medium text-[#1F2937]">{{ state.borrowerProfile.contactNumber }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Address</dt>
                        <dd class="font-medium text-[#1F2937]">{{ state.borrowerProfile.address }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Registration Date</dt>
                        <dd class="font-medium text-[#1F2937]">{{ state.borrowerProfile.registrationDate }}</dd>
                    </div>
                </dl>
            </section>

            <!-- Edit Profile & Change Password -->
            <div class="lg:col-span-2 space-y-6">
                <form @submit.prevent="saveProfile" class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-xs space-y-4">
                    <h3 class="font-serif text-base font-semibold text-[#1F2937]">Edit Profile</h3>
                    <p v-if="profileError" class="text-xs font-medium text-red-600">{{ profileError }}</p>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Full Name</label>
                            <input v-model="profileForm.name" type="text" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm focus:border-[#40916C] focus:outline-none" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Email Address</label>
                            <input v-model="profileForm.email" type="email" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm focus:border-[#40916C] focus:outline-none" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Contact Number</label>
                            <input v-model="profileForm.contactNumber" type="text" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm focus:border-[#40916C] focus:outline-none" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Address</label>
                            <input v-model="profileForm.address" type="text" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm focus:border-[#40916C] focus:outline-none" />
                        </div>
                    </div>

                    <button type="submit" class="rounded-xl bg-[#1B4332] px-4 py-2 text-xs font-semibold text-white hover:bg-[#40916C]">
                        Save Changes
                    </button>
                </form>

                <form @submit.prevent="savePassword" class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-xs space-y-4">
                    <h3 class="font-serif text-base font-semibold text-[#1F2937]">Change Access Code (Simulated)</h3>
                    <p v-if="passwordError" class="text-xs font-medium text-red-600">{{ passwordError }}</p>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Current Access Code</label>
                            <input v-model="passwordForm.currentCode" type="password" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm focus:border-[#40916C] focus:outline-none" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">New Access Code</label>
                            <input v-model="passwordForm.newCode" type="password" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm focus:border-[#40916C] focus:outline-none" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Confirm Access Code</label>
                            <input v-model="passwordForm.confirmCode" type="password" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm focus:border-[#40916C] focus:outline-none" />
                        </div>
                    </div>

                    <button type="submit" class="rounded-xl border border-[#1B4332] px-4 py-2 text-xs font-semibold text-[#1B4332] hover:bg-[#D8F3DC]/40">
                        Update Access Code
                    </button>
                </form>
            </div>
        </div>
    </BorrowerLayout>
</template>
