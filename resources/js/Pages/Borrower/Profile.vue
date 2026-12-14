<script setup>
import { computed, ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import BorrowerLayout from '@/Components/Borrower/BorrowerLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import StatusBadge from '@/Components/Borrower/StatusBadge.vue';

const props = defineProps({ profile: { type: Object, required: true } });
const page = usePage();
const profileConfirmOpen = ref(false);
const passwordConfirmOpen = ref(false);
const profileForm = useForm({
    name: props.profile.name,
    username: props.profile.username,
    email: props.profile.email || '',
    phone: props.profile.phone || '',
    profile_picture: null,
});
const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});
const initials = computed(() => props.profile.name.split(' ').map((part) => part[0]).join('').slice(0, 2).toUpperCase());
const saveProfile = () => { profileConfirmOpen.value = true; };
const confirmSaveProfile = () => profileForm.put('/borrower_dashboard/profile', {
    preserveScroll: true,
    forceFormData: true,
    onSuccess: () => { profileConfirmOpen.value = false; },
});
const changePassword = () => { passwordConfirmOpen.value = true; };
const confirmChangePassword = () => passwordForm.put('/borrower_dashboard/password', {
    preserveScroll: true,
    onSuccess: () => {
        passwordConfirmOpen.value = false;
        passwordForm.reset();
    },
});
</script>

<template>
    <Head title="Borrower Profile" />

    <BorrowerLayout title="Profile">
        <div class="space-y-5">
            <p v-if="page.props.flash?.status" role="status" class="rounded-xl border border-[#40916C]/30 bg-white px-4 py-3 text-sm font-medium text-[#1B4332]">
                {{ page.props.flash.status }}
            </p>
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <section class="space-y-4 rounded-2xl border border-stone-200/80 bg-white p-6 shadow-xs">
                    <div class="flex items-center gap-4">
                        <img v-if="profile.photoUrl" :src="profile.photoUrl" alt="Profile picture" class="h-14 w-14 rounded-2xl object-cover" />
                        <div v-else class="flex h-14 w-14 items-center justify-center rounded-2xl bg-[#1B4332] font-serif text-xl font-semibold text-[#D8F3DC]">{{ initials }}</div>
                        <div>
                            <h2 class="font-serif text-lg font-semibold">{{ profile.name }}</h2>
                            <p class="text-xs text-gray-500">{{ profile.username }}</p>
                            <StatusBadge class="mt-1" :status="profile.status" />
                        </div>
                    </div>
                    <dl class="space-y-2 border-t border-stone-100 pt-4 text-xs">
                        <div><dt class="text-gray-500">Role</dt><dd class="font-semibold">{{ profile.role }}</dd></div>
                        <div><dt class="text-gray-500">Email</dt><dd class="font-medium">{{ profile.email || 'Not set' }}</dd></div>
                        <div><dt class="text-gray-500">Contact Number</dt><dd class="font-medium">{{ profile.phone || 'Not set' }}</dd></div>
                        <div><dt class="text-gray-500">Registration Date</dt><dd class="font-medium">{{ profile.registeredAt || '—' }}</dd></div>
                    </dl>
                </section>

                <div class="space-y-5 lg:col-span-2">
                    <form @submit.prevent="saveProfile" class="space-y-4 rounded-2xl border border-stone-200/80 bg-white p-6 shadow-xs">
                        <h3 class="font-serif text-base font-semibold">Edit Profile</h3>
                        <div class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-medium">Full Name</label>
                                <input v-model="profileForm.name" required class="w-full rounded-xl border border-stone-200 px-3 py-2" />
                                <p v-if="profileForm.errors.name" class="mt-1 text-xs text-red-600">{{ profileForm.errors.name }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium">Username</label>
                                <input v-model="profileForm.username" required class="w-full rounded-xl border border-stone-200 px-3 py-2" />
                                <p v-if="profileForm.errors.username" class="mt-1 text-xs text-red-600">{{ profileForm.errors.username }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium">Email</label>
                                <input v-model="profileForm.email" type="email" class="w-full rounded-xl border border-stone-200 px-3 py-2" />
                                <p v-if="profileForm.errors.email" class="mt-1 text-xs text-red-600">{{ profileForm.errors.email }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium">Contact Number</label>
                                <input v-model="profileForm.phone" type="tel" inputmode="tel" maxlength="20" pattern="(?=(?:.*[0-9]){7,})\+?[0-9][0-9\s().-]{5,18}[0-9]" title="Enter a valid phone number with at least 7 digits." class="w-full rounded-xl border border-stone-200 px-3 py-2" />
                                <p v-if="profileForm.errors.phone" class="mt-1 text-xs text-red-600">{{ profileForm.errors.phone }}</p>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-xs font-medium">Profile Picture</label>
                                <input type="file" accept="image/*" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm" @input="profileForm.profile_picture = $event.target.files[0]" />
                                <p v-if="profileForm.errors.profile_picture" class="mt-1 text-xs text-red-600">{{ profileForm.errors.profile_picture }}</p>
                            </div>
                        </div>
                        <button :disabled="profileForm.processing" type="submit" class="rounded-xl bg-[#1B4332] px-4 py-2 text-xs font-semibold text-white disabled:opacity-50">Save Changes</button>
                    </form>

                    <form @submit.prevent="changePassword" class="space-y-4 rounded-2xl border border-stone-200/80 bg-white p-6 shadow-xs">
                        <h3 class="font-serif text-base font-semibold">Change Password</h3>
                        <div class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-3">
                            <div>
                                <label class="mb-1 block text-xs font-medium">Current Password</label>
                                <input v-model="passwordForm.current_password" type="password" required autocomplete="current-password" class="w-full rounded-xl border border-stone-200 px-3 py-2" />
                                <p v-if="passwordForm.errors.current_password" class="mt-1 text-xs text-red-600">{{ passwordForm.errors.current_password }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium">New Password</label>
                                <input v-model="passwordForm.password" type="password" required autocomplete="new-password" class="w-full rounded-xl border border-stone-200 px-3 py-2" />
                                <p v-if="passwordForm.errors.password" class="mt-1 text-xs text-red-600">{{ passwordForm.errors.password }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium">Confirm Password</label>
                                <input v-model="passwordForm.password_confirmation" type="password" required autocomplete="new-password" class="w-full rounded-xl border border-stone-200 px-3 py-2" />
                            </div>
                        </div>
                        <button :disabled="passwordForm.processing" type="submit" class="rounded-xl border border-[#1B4332] px-4 py-2 text-xs font-semibold text-[#1B4332] disabled:opacity-50">Update Password</button>
                    </form>
                </div>
            </div>
        </div>
        <ConfirmModal
            :open="profileConfirmOpen"
            title="Save profile changes?"
            :record-name="profile.name"
            :description="`Update your account profile${profileForm.profile_picture ? ' and replace your profile picture' : ''}?`"
            confirm-label="Save Profile"
            variant="warning"
            :loading="profileForm.processing"
            :error="Object.values(profileForm.errors).join(' ')"
            @close="profileConfirmOpen = false"
            @confirm="confirmSaveProfile"
        />
        <ConfirmModal
            :open="passwordConfirmOpen"
            title="Change password?"
            description="Your current password will be replaced. Confirm only if you intend to use the new password."
            confirm-label="Change Password"
            variant="warning"
            :loading="passwordForm.processing"
            :error="Object.values(passwordForm.errors).join(' ')"
            @close="passwordConfirmOpen = false"
            @confirm="confirmChangePassword"
        />
    </BorrowerLayout>
</template>
