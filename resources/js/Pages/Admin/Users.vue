<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import ConfirmDialog from '@/Components/ConfirmDialog.vue'
import InputError from '@/Components/InputError.vue'
import Modal from '@/Components/Modal.vue'
import { Head, useForm, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

const props = defineProps({ users: { type: Array, default: () => [] } })
const page = usePage()
const query = ref('')
const deletionTarget = ref(null)
const editingTarget = ref(null)
const passwordTarget = ref(null)
const deletion = useForm({})
const editForm = useForm({ name: '', email: '' })
const passwordForm = useForm({ password: '', password_confirmation: '' })

const roleLabels = { super_admin: 'Super Admin', user: 'Pengguna', tenant: 'Tenant' }
const filtered = computed(() => props.users.filter((user) => `${user.name} ${user.email} ${roleLabels[user.role]}`.toLowerCase().includes(query.value.toLowerCase())))
const canDelete = (user) => user.id !== page.props.auth.user.id && user.role === 'user' && !user.tenant
const canResetPassword = (user) => user.role !== 'super_admin'

const openEdit = (user) => {
  editingTarget.value = user
  editForm.name = user.name
  editForm.email = user.email
  editForm.clearErrors()
}

const closeEdit = () => {
  editingTarget.value = null
  editForm.reset()
  editForm.clearErrors()
}

const submitEdit = () => editForm.patch(route('admin.users.update', editingTarget.value.id), {
  preserveScroll: true,
  onSuccess: closeEdit,
})

const openPasswordReset = (user) => {
  passwordTarget.value = user
  passwordForm.reset()
  passwordForm.clearErrors()
}

const closePasswordReset = () => {
  passwordTarget.value = null
  passwordForm.reset()
  passwordForm.clearErrors()
}

const submitPasswordReset = () => passwordForm.put(route('admin.users.password', passwordTarget.value.id), {
  preserveScroll: true,
  onSuccess: closePasswordReset,
})

const confirmDelete = () => deletion.delete(route('admin.deleteUser', deletionTarget.value.id), {
  preserveScroll: true,
  onSuccess: () => { deletionTarget.value = null },
})
</script>

<template>
  <Head title="Daftar Pengguna" />
  <AuthenticatedLayout>
    <main class="brand-page px-4 py-7 sm:px-8">
      <div class="mx-auto max-w-6xl space-y-6">
        <section class="brand-hero rounded-3xl p-6 sm:p-8">
          <p class="brand-kicker text-xs">Kontrol akses</p>
          <h1 class="mt-2 text-2xl font-black">Daftar Pengguna</h1>
          <p class="mt-2 max-w-2xl text-sm leading-6 text-brand-100">Perbarui identitas akun atau atur ulang password. Role tenant tetap ditentukan oleh hasil seleksi.</p>
        </section>

        <section class="brand-card overflow-hidden rounded-3xl">
          <div class="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div><h2 class="font-black text-slate-900">Semua akun</h2><p class="mt-1 text-sm text-slate-500">{{ filtered.length }} akun</p></div>
            <input v-model="query" type="search" placeholder="Cari nama atau email" class="rounded-xl border-slate-200 text-sm sm:w-80" />
          </div>

          <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
              <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr><th class="px-6 py-4">Nama</th><th class="px-6 py-4">Email</th><th class="px-6 py-4">Role</th><th class="px-6 py-4 text-right">Tindakan</th></tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <tr v-for="user in filtered" :key="user.id">
                  <td class="px-6 py-4 font-bold text-slate-800">{{ user.name }}</td>
                  <td class="px-6 py-4 text-slate-600">{{ user.email }}</td>
                  <td class="px-6 py-4"><span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">{{ roleLabels[user.role] }}</span></td>
                  <td class="px-6 py-4">
                    <div class="flex items-center justify-end gap-1.5 whitespace-nowrap">
                      <button type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-700 transition hover:bg-brand-100 hover:text-brand-900" :title="`Edit akun ${user.name}`" :aria-label="`Edit akun ${user.name}`" @click="openEdit(user)">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 3.487a2.25 2.25 0 0 1 3.182 3.182L8.25 18.463 3 20l1.537-5.25L16.862 3.487Z"/><path stroke-linecap="round" d="m14.75 5.6 3.65 3.65"/></svg>
                        <span class="sr-only">Edit akun</span>
                      </button>
                      <button v-if="canResetPassword(user)" type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-700 transition hover:bg-amber-100 hover:text-amber-900" :title="`Reset password ${user.name}`" :aria-label="`Reset password ${user.name}`" @click="openPasswordReset(user)">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 8a5 5 0 1 0 1.46 3.54L22 6v4h-4V6l-1.54 1.54A5 5 0 0 0 15 8Z"/><path stroke-linecap="round" d="M6.5 13.5 4 16v3h3v-2h2v-2h2"/></svg>
                        <span class="sr-only">Reset password</span>
                      </button>
                      <span v-else class="inline-flex h-9 w-9 cursor-help items-center justify-center rounded-xl bg-slate-100 text-slate-400" title="Password Super Admin diubah melalui Profil" aria-label="Password Super Admin diubah melalui Profil">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="10" width="14" height="10" rx="2"/><path stroke-linecap="round" d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                        <span class="sr-only">Password melalui Profil</span>
                      </span>
                      <button v-if="canDelete(user)" type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-red-50 text-red-700 transition hover:bg-red-100 hover:text-red-900" :title="`Hapus akun ${user.name}`" :aria-label="`Hapus akun ${user.name}`" @click="deletionTarget = user">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M9 7V4h6v3m-9 0 1 13h10l1-13M10 11v5m4-5v5"/></svg>
                        <span class="sr-only">Hapus akun</span>
                      </button>
                    </div>
                  </td>
                </tr>
                <tr v-if="filtered.length === 0"><td colspan="4" class="px-6 py-10 text-center text-slate-500">Tidak ada akun yang cocok.</td></tr>
              </tbody>
            </table>
          </div>
        </section>
      </div>
    </main>

    <Modal :show="Boolean(editingTarget)" max-width="lg" @close="closeEdit">
      <form class="space-y-5 p-6" @submit.prevent="submitEdit">
        <div><p class="text-xs font-bold uppercase tracking-widest text-brand-700">Edit akun</p><h2 class="mt-1 text-xl font-black text-slate-900">Perbarui data pengguna</h2><p class="mt-1 text-sm text-slate-500">Role akun tidak diubah dari formulir ini.</p></div>
        <div><label for="admin-user-name" class="text-sm font-bold text-slate-700">Nama</label><input id="admin-user-name" v-model="editForm.name" type="text" required class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="editForm.errors.name" class="mt-2" /></div>
        <div><label for="admin-user-email" class="text-sm font-bold text-slate-700">Email</label><input id="admin-user-email" v-model="editForm.email" type="email" required class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="editForm.errors.email" class="mt-2" /></div>
        <div class="flex justify-end gap-3 pt-2"><button type="button" class="rounded-xl border border-slate-200 px-4 py-2.5 font-bold text-slate-600" @click="closeEdit">Batal</button><button type="submit" :disabled="editForm.processing" class="rounded-xl bg-brand-700 px-4 py-2.5 font-bold text-white disabled:opacity-50">Simpan perubahan</button></div>
      </form>
    </Modal>

    <Modal :show="Boolean(passwordTarget)" max-width="lg" @close="closePasswordReset">
      <form class="space-y-5 p-6" @submit.prevent="submitPasswordReset">
        <div><p class="text-xs font-bold uppercase tracking-widest text-amber-700">Reset password</p><h2 class="mt-1 text-xl font-black text-slate-900">Atur password sementara</h2><p class="mt-1 text-sm text-slate-500">Untuk akun <strong>{{ passwordTarget?.name }}</strong>. Sampaikan password baru kepada pemilik akun melalui kanal yang aman.</p></div>
        <div><label for="admin-new-password" class="text-sm font-bold text-slate-700">Password baru</label><input id="admin-new-password" v-model="passwordForm.password" type="password" required autocomplete="new-password" class="mt-2 w-full rounded-xl border-slate-200" /><p class="mt-2 text-xs text-slate-500">Minimal 8 karakter.</p><InputError :message="passwordForm.errors.password" class="mt-2" /></div>
        <div><label for="admin-confirm-password" class="text-sm font-bold text-slate-700">Konfirmasi password baru</label><input id="admin-confirm-password" v-model="passwordForm.password_confirmation" type="password" required autocomplete="new-password" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="passwordForm.errors.password_confirmation" class="mt-2" /></div>
        <div class="flex justify-end gap-3 pt-2"><button type="button" class="rounded-xl border border-slate-200 px-4 py-2.5 font-bold text-slate-600" @click="closePasswordReset">Batal</button><button type="submit" :disabled="passwordForm.processing" class="rounded-xl bg-amber-600 px-4 py-2.5 font-bold text-white disabled:opacity-50">Reset password</button></div>
      </form>
    </Modal>

    <ConfirmDialog :show="Boolean(deletionTarget)" title="Hapus akun pengguna?" :message="`Akun ${deletionTarget?.name || ''} akan dihapus permanen.`" action="Hapus Akun" :processing="deletion.processing" @close="deletionTarget = null" @confirm="confirmDelete"><InputError :message="deletion.errors.user" /></ConfirmDialog>
  </AuthenticatedLayout>
</template>
