<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { Head, Link } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

const props = defineProps({
  totals: Object,
  recentApplicants: { type: Array, default: () => [] },
})

const query = ref('')
const status = ref('')

const filtered = computed(() => props.recentApplicants.filter((item) => {
  const haystack = `${item.nama_tenant} ${item.user?.name} ${item.inkubis?.nama_program}`.toLowerCase()
  return (!status.value || item.status === status.value) && haystack.includes(query.value.toLowerCase())
}))

const statusLabel = {
  in_review: 'Dalam seleksi',
  awaiting_final: 'Menunggu penetapan',
  accepted: 'Diterima',
  rejected: 'Ditolak',
}

const stageLabel = {
  documents: 'Kelengkapan berkas',
  interview: 'Wawancara',
  field_validation: 'Validasi lapangan',
  final_decision: 'Penetapan tenant',
  completed: 'Selesai',
}

const statusClass = (value) => ({
  in_review: 'bg-amber-50 text-amber-800 ring-amber-200',
  awaiting_final: 'bg-blue-50 text-blue-800 ring-blue-200',
  accepted: 'bg-emerald-50 text-emerald-800 ring-emerald-200',
  rejected: 'bg-red-50 text-red-800 ring-red-200',
}[value] || 'bg-slate-50 text-slate-700 ring-slate-200')
</script>

<template>
  <Head title="Seleksi Calon Tenant" />
  <AuthenticatedLayout>
    <main class="min-h-screen bg-slate-50 px-4 py-7 sm:px-8">
      <div class="mx-auto max-w-7xl space-y-6">
        <section class="overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-900 via-emerald-800 to-teal-700 p-6 text-white shadow-xl sm:p-9">
          <p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-200">Kontrol Super Admin</p>
          <div class="mt-2 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div><h1 class="text-2xl font-black sm:text-3xl">Seleksi Calon Tenant</h1><p class="mt-2 max-w-2xl text-sm leading-6 text-emerald-100">Kelola pemeriksaan berkas, wawancara, validasi lapangan, dan penetapan tenant dari satu alur.</p></div>
            <div class="flex flex-wrap gap-2"><Link :href="route('admin.kelola-program')" class="rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-900">Kelola Program</Link><Link :href="route('admin.kelola-user')" class="rounded-xl border border-white/40 px-4 py-2.5 text-sm font-bold text-white">Daftar Pengguna</Link></div>
          </div>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <article v-for="item in [
            ['Total pendaftaran', totals.registrations],
            ['Dalam seleksi', totals.inReview],
            ['Menunggu penetapan', totals.awaitingFinal],
            ['Tenant aktif', totals.tenants],
          ]" :key="item[0]" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">{{ item[0] }}</p><p class="mt-2 text-3xl font-black text-slate-900">{{ item[1] }}</p>
          </article>
        </section>

        <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
          <div class="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div><h2 class="text-lg font-black text-slate-900">Pipeline pendaftaran</h2><p class="mt-1 text-sm text-slate-500">{{ filtered.length }} pendaftaran ditampilkan</p></div>
            <div class="flex flex-col gap-2 sm:flex-row">
              <input v-model="query" type="search" placeholder="Cari usaha, pendaftar, atau program" class="w-full rounded-xl border-slate-200 text-sm sm:w-72" />
              <select v-model="status" class="rounded-xl border-slate-200 text-sm"><option value="">Semua status</option><option v-for="(label, value) in statusLabel" :key="value" :value="value">{{ label }}</option></select>
            </div>
          </div>

          <div v-if="!filtered.length" class="px-6 py-16 text-center"><p class="font-bold text-slate-700">Belum ada pendaftaran</p><p class="mt-1 text-sm text-slate-500">Pendaftaran baru akan muncul setelah pengguna mengirim formulir program.</p></div>
          <div v-else class="divide-y divide-slate-100">
            <Link v-for="item in filtered" :key="item.id" :href="route('admin.registrations.show', item.id)" class="grid gap-4 p-5 transition hover:bg-emerald-50/50 sm:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_auto] sm:items-center sm:p-6">
              <div class="min-w-0"><p class="truncate font-black text-slate-900">{{ item.nama_tenant }}</p><p class="mt-1 truncate text-sm text-slate-500">{{ item.user?.name }} · {{ item.user?.email }}</p></div>
              <div><p class="text-xs font-bold uppercase tracking-wide text-slate-400">Tahap saat ini</p><p class="mt-1 text-sm font-bold text-slate-700">{{ stageLabel[item.current_stage] || item.current_stage }}</p><p class="mt-1 text-xs text-slate-500">{{ item.inkubis?.nama_program }}</p></div>
              <div class="flex items-center justify-between gap-3 sm:justify-end"><span class="inline-flex rounded-full px-3 py-1 text-xs font-bold ring-1 ring-inset" :class="statusClass(item.status)">{{ statusLabel[item.status] || item.status }}</span><span class="text-xl text-slate-400">›</span></div>
            </Link>
          </div>
        </section>
      </div>
    </main>
  </AuthenticatedLayout>
</template>
