<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import ConfirmDialog from '@/Components/ConfirmDialog.vue'
import InputError from '@/Components/InputError.vue'
import { Head, useForm, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

const props = defineProps({ users: { type: Array, default: () => [] } })
const page = usePage()
const query = ref('')
const selected = ref(null)
const deletion = useForm({})
const roleLabels = { super_admin: 'Super Admin', user: 'Pengguna', tenant: 'Tenant' }
const filtered = computed(() => props.users.filter((user) => `${user.name} ${user.email} ${roleLabels[user.role]}`.toLowerCase().includes(query.value.toLowerCase())))
const canDelete = (user) => user.id !== page.props.auth.user.id && user.role === 'user' && !user.tenant
const confirmDelete = () => deletion.delete(route('admin.deleteUser', selected.value.id), { onSuccess: () => { selected.value = null } })
</script>

<template>
  <Head title="Daftar Pengguna" />
  <AuthenticatedLayout>
    <main class="min-h-screen bg-slate-50 px-4 py-7 sm:px-8"><div class="mx-auto max-w-6xl space-y-6">
      <section class="rounded-3xl bg-slate-950 p-6 text-white shadow-xl sm:p-8"><p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-300">Kontrol akses</p><h1 class="mt-2 text-2xl font-black">Daftar Pengguna</h1><p class="mt-2 max-w-2xl text-sm leading-6 text-slate-300">Sistem hanya memakai role Super Admin, Pengguna, dan Tenant. Tenant dibentuk melalui hasil seleksi, bukan perubahan role manual.</p></section>
      <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between"><div><h2 class="font-black text-slate-900">Semua akun</h2><p class="mt-1 text-sm text-slate-500">{{ filtered.length }} akun</p></div><input v-model="query" type="search" placeholder="Cari nama atau email" class="rounded-xl border-slate-200 text-sm sm:w-80" /></div>
        <div class="overflow-x-auto"><table class="w-full min-w-[680px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-6 py-4">Nama</th><th class="px-6 py-4">Email</th><th class="px-6 py-4">Role</th><th class="px-6 py-4 text-right">Tindakan</th></tr></thead><tbody class="divide-y divide-slate-100"><tr v-for="user in filtered" :key="user.id"><td class="px-6 py-4 font-bold text-slate-800">{{ user.name }}</td><td class="px-6 py-4 text-slate-600">{{ user.email }}</td><td class="px-6 py-4"><span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">{{ roleLabels[user.role] }}</span></td><td class="px-6 py-4 text-right"><button v-if="canDelete(user)" type="button" class="font-bold text-red-700" @click="selected = user">Hapus</button><span v-else class="text-xs text-slate-400">Dilindungi</span></td></tr></tbody></table></div>
      </section>
    </div></main>
    <ConfirmDialog :show="Boolean(selected)" title="Hapus akun pengguna?" :message="`Akun ${selected?.name || ''} akan dihapus permanen.`" action="Hapus Akun" :processing="deletion.processing" @close="selected = null" @confirm="confirmDelete"><InputError :message="deletion.errors.user" /></ConfirmDialog>
  </AuthenticatedLayout>
</template>
