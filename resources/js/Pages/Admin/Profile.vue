<script setup>
import { reactive, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Admin/AdminLayout.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';
import { pushToast, useAdminPrototype } from '@/Stores/borrowerPrototypeStore';

defineProps({ prototypeMode: { type: Boolean, default: false } });

const { state } = useAdminPrototype();

const profileForm = reactive({
    name: state.adminProfile.name,
    email: state.adminProfile.email,
    contactNumber: state.adminProfile.contactNumber,
});
const passwordForm = reactive({ current: '', next: '', confirm: '' });
const passwordError = ref('');

const saveProfile = () => {
    state.adminProfile.name = profileForm.name;
    state.adminProfile.email = profileForm.email;
    state.adminProfile.contactNumber = profileForm.contactNumber;
    pushToast('Admin profile updated in prototype state.', 'success');
};

const savePassword = () => {
    if (!passwordForm.current || passwordForm.next.length < 8) {
        passwordError.value = 'New access code must be at least 8 characters.';
        return;
    }
    if (passwordForm.next !== passwordForm.confirm) {
        passwordError.value = 'Access code confirmation does not match.';
        return;
    }
    passwordError.value = '';
    passwordForm.current = '';
    passwordForm.next = '';
    passwordForm.confirm = '';
    pushToast('Access code change simulated (no database modified).', 'success');
};
</script>

<template>
    <Head title="Admin Profile" />

    <AdminLayout title="Profile" :prototype-mode="prototypeMode">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <section class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-xs space-y-4">
                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-[#1B4332] font-serif text-xl font-semibold text-[#D8F3DC]">
                        AD
                    </div>
                    <div>
                        <h2 class="font-serif text-lg font-semibold">{{ state.adminProfile.name }}</h2>
                        <p class="text-xs text-gray-500">{{ state.adminProfile.adminId }}</p>
                        <div class="mt-1 flex gap-2">
                            <StatusBadge :status="state.adminProfile.status" />
                        </div>
                    </div>
                </div>
                <dl class="space-y-2 border-t border-stone-100 pt-4 text-xs">
                    <div><dt class="text-gray-500">Role</dt><dd class="font-semibold">{{ state.adminProfile.role }}</dd></div>
                    <div><dt class="text-gray-500">Email</dt><dd class="font-medium">{{ state.adminProfile.email }}</dd></div>
                    <div><dt class="text-gray-500">Contact</dt><dd class="font-medium">{{ state.adminProfile.contactNumber }}</dd></div>
                </dl>
            </section>

            <div class="lg:col-span-2 space-y-6">
                <form @submit.prevent="saveProfile" class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-xs space-y-4">
                    <h3 class="font-serif text-base font-semibold">Edit Profile</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                        <div><label class="block text-xs font-medium mb-1">Full Name</label><input v-model="profileForm.name" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                        <div><label class="block text-xs font-medium mb-1">Email</label><input v-model="profileForm.email" type="email" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                        <div><label class="block text-xs font-medium mb-1">Contact</label><input v-model="profileForm.contactNumber" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                    </div>
                    <button type="submit" class="rounded-xl bg-[#1B4332] px-4 py-2 text-xs font-semibold text-white">Save Profile</button>
                </form>

                <form @submit.prevent="savePassword" class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-xs space-y-4">
                    <h3 class="font-serif text-base font-semibold">Change Access Code (Simulated)</h3>
                    <p v-if="passwordError" class="text-xs font-medium text-red-600">{{ passwordError }}</p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                        <div><label class="block text-xs font-medium mb-1">Current</label><input v-model="passwordForm.current" type="password" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                        <div><label class="block text-xs font-medium mb-1">New</label><input v-model="passwordForm.next" type="password" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                        <div><label class="block text-xs font-medium mb-1">Confirm</label><input v-model="passwordForm.confirm" type="password" class="w-full rounded-xl border border-stone-200 px-3 py-2" /></div>
                    </div>
                    <button type="submit" class="rounded-xl border border-[#1B4332] px-4 py-2 text-xs font-semibold text-[#1B4332]">Update Access Code</button>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
