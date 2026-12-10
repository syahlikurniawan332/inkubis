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
    <main class="brand-page px-4 py-7 sm:px-8">
      <div class="mx-auto max-w-7xl space-y-6">
        <section class="brand-hero rounded-3xl p-6 sm:p-9">
          <p class="brand-kicker text-xs">Pusat Kendali Super Admin</p>
          <div class="mt-2 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div><h1 class="text-2xl font-black sm:text-3xl">Ringkasan Operasional INBIS</h1><p class="mt-2 max-w-2xl text-sm leading-6 text-brand-100">Lihat pekerjaan yang perlu ditindaklanjuti, lalu masuk ke seleksi, monitoring rutin, atau evaluasi formal tanpa berpindah-pindah menu.</p></div>
            <div class="flex flex-wrap gap-2"><Link :href="route('admin.evaluations.index')" class="rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-brand-950">Evaluasi Formal</Link><Link :href="route('admin.monitoring.index')" class="rounded-xl border border-white/40 bg-white/5 px-4 py-2.5 text-sm font-bold text-white backdrop-blur">Monitoring Rutin</Link></div>
          </div>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
          <article v-for="item in [
            ['Total pendaftaran', totals.registrations],
            ['Dalam seleksi', totals.inReview],
            ['Laporan perlu divalidasi', totals.reportsWaiting],
            ['Evaluasi perlu diperiksa', totals.evaluationsWaiting],
          ]" :key="item[0]" class="brand-card rounded-2xl p-5">
            <p class="text-sm font-medium text-slate-500">{{ item[0] }}</p><p class="mt-2 text-3xl font-black text-slate-900">{{ item[1] }}</p>
          </article>
        </section>

        <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
          <Link v-for="module in [
            {title:'Program & Pendaftaran',text:'Atur program, jadwal, dan periode pendaftaran.',route:'admin.kelola-program'},
            {title:'Monitoring Rutin',text:'Pantau laporan bulanan, KPI, dan validasi tenant.',route:'admin.monitoring.index'},
            {title:'Evaluasi Formal',text:'Kelola empat instrumen evaluasi resmi 2026.',route:'admin.evaluations.index'},
            {title:'Pembelajaran Inkubasi',text:'Kelola materi, bank soal, dan tes Klasikal.',route:'admin.learning.index'},
          ]" :key="module.title" :href="route(module.route)" class="brand-card brand-card-interactive rounded-2xl p-5"><span class="inline-flex rounded-lg bg-brand-50 px-3 py-1 text-[10px] font-black uppercase tracking-wide text-brand-800">Buka modul</span><h2 class="mt-4 font-black text-slate-900">{{ module.title }}</h2><p class="mt-2 text-sm leading-6 text-slate-500">{{ module.text }}</p></Link>
        </section>

        <section class="brand-card overflow-hidden rounded-3xl">
          <div class="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div><h2 class="text-lg font-black text-slate-900">Pipeline seleksi calon tenant</h2><p class="mt-1 text-sm text-slate-500">{{ filtered.length }} pendaftaran ditampilkan</p></div>
            <div class="flex flex-col gap-2 sm:flex-row">
              <input v-model="query" type="search" placeholder="Cari usaha, pendaftar, atau program" class="w-full rounded-xl border-slate-200 text-sm sm:w-72" />
              <select v-model="status" class="rounded-xl border-slate-200 text-sm"><option value="">Semua status</option><option v-for="(label, value) in statusLabel" :key="value" :value="value">{{ label }}</option></select>
            </div>
          </div>

          <div v-if="!filtered.length" class="px-6 py-16 text-center"><p class="font-bold text-slate-700">Belum ada pendaftaran</p><p class="mt-1 text-sm text-slate-500">Pendaftaran baru akan muncul setelah pengguna mengirim formulir program.</p></div>
          <div v-else class="divide-y divide-slate-100">
            <Link v-for="item in filtered" :key="item.id" :href="route('admin.registrations.show', item.id)" class="grid gap-4 p-5 transition hover:bg-brand-50/70 sm:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_auto] sm:items-center sm:p-6">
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
