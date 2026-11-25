<script setup>
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);

const form = useForm({
    password: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;

    nextTick(() => passwordInput.value?.focus());
};

const deleteUser = () => {
    if (form.processing) return;
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value?.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;

    form.clearErrors();
    form.reset();
};
</script>

<template>
    <section class="space-y-4">
        <header><h2 class="text-lg font-medium text-gray-900">Hapus Akun</h2><p class="mt-1 text-sm text-gray-600">Akun yang masih terkait data program tidak dapat dihapus. Hubungi Super Admin jika memerlukan bantuan.</p></header>
        <DangerButton @click="confirmUserDeletion">Hapus Akun</DangerButton>
        <ConfirmDialog :show="confirmingUserDeletion" title="Hapus akun Anda?" message="Akun akan dihapus. Masukkan password untuk melanjutkan." action="Hapus Akun" :processing="form.processing" @close="closeModal" @confirm="deleteUser">
            <InputLabel for="delete-account-password" value="Password saat ini" /><TextInput id="delete-account-password" ref="passwordInput" v-model="form.password" type="password" class="mt-1 block w-full" autocomplete="current-password" /><InputError :message="form.errors.password" class="mt-2" />
        </ConfirmDialog>
    </section>
</template>
