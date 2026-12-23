<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { computed, onBeforeUnmount, reactive, watch } from 'vue'

const props = defineProps({
  totals: Object,
  registrations: { type: Object, default: () => ({ data: [] }) },
  filters: { type: Object, default: () => ({}) },
  programs: { type: Array, default: () => [] },
})

const filterForm = reactive({
  q: props.filters.q || '',
  status: props.filters.status || 'active',
  program: props.filters.program || '',
  perPage: props.filters.perPage || 10,
})

const applicants = computed(() => props.registrations?.data || [])
const activeCount = computed(() => (props.totals.inReview || 0) + (props.totals.awaitingFinal || 0))

const statusFilters = computed(() => [
  { value: 'active', label: 'Perlu diproses', count: activeCount.value },
  { value: 'in_review', label: 'Dalam seleksi', count: props.totals.inReview || 0 },
  { value: 'awaiting_final', label: 'Menunggu penetapan', count: props.totals.awaitingFinal || 0 },
  { value: 'accepted', label: 'Diterima', count: props.totals.accepted || 0 },
  { value: 'rejected', label: 'Ditolak', count: props.totals.rejected || 0 },
  { value: 'all', label: 'Semua', count: props.totals.registrations || 0 },
])

const visit = () => {
  router.get(route('admin.dashboard'), {
    q: filterForm.q || undefined,
    status: filterForm.status,
    program: filterForm.program || undefined,
    per_page: filterForm.perPage,
  }, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: ['registrations', 'filters'],
  })
}

const setStatus = (value) => {
  if (filterForm.status === value) return
  filterForm.status = value
  visit()
}

const resetFilters = () => {
  suppressSearchWatch = true
  filterForm.q = ''
  filterForm.status = 'active'
  filterForm.program = ''
  filterForm.perPage = 10
  visit()
}

let searchTimer
let suppressSearchWatch = false
watch(() => filterForm.q, () => {
  if (suppressSearchWatch) {
    suppressSearchWatch = false
    return
  }
  window.clearTimeout(searchTimer)
  searchTimer = window.setTimeout(visit, 350)
})
onBeforeUnmount(() => window.clearTimeout(searchTimer))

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

const hasCustomFilters = computed(() => Boolean(
  filterForm.q || filterForm.program || filterForm.status !== 'active' || Number(filterForm.perPage) !== 10
))
</script>

<template>
  <Head title="Seleksi Calon Tenant" />
  <AuthenticatedLayout>
    <main class="brand-page px-4 py-7 sm:px-8">
      <div class="mx-auto max-w-7xl space-y-6">
        <section class="brand-hero rounded-3xl p-6 sm:p-9">
          <p class="brand-kicker text-xs">Pusat Kendali Super Admin</p>
          <div class="mt-2 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div><h1 class="text-2xl font-black sm:text-3xl">Ringkasan Operasional INBIS</h1><p class="mt-2 max-w-2xl text-sm leading-6 text-brand-100">Pantau pendaftaran calon tenant dan akses modul operasional dari satu tempat.</p></div>
          </div>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
          <article v-for="item in [
            ['Total pendaftaran', totals.registrations],
            ['Dalam seleksi', totals.inReview],
            ['Menunggu penetapan', totals.awaitingFinal],
          ]" :key="item[0]" class="brand-card rounded-2xl p-5">
            <p class="text-sm font-medium text-slate-500">{{ item[0] }}</p><p class="mt-2 text-3xl font-black text-slate-900">{{ item[1] }}</p>
          </article>
        </section>

        <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
          <Link v-for="module in [
            {title:'Program & Pendaftaran',text:'Atur program, jadwal, dan periode pendaftaran.',route:'admin.kelola-program'},
            {title:'Pengguna',text:'Kelola akun pengguna dan hak akses sistem.',route:'admin.kelola-user'},
            {title:'Pembelajaran Inkubasi',text:'Kelola materi, bank soal, dan tes Klasikal.',route:'admin.learning.index'},
          ]" :key="module.title" :href="route(module.route)" class="brand-card brand-card-interactive rounded-2xl p-5"><span class="inline-flex rounded-lg bg-brand-50 px-3 py-1 text-[10px] font-black uppercase tracking-wide text-brand-800">Buka modul</span><h2 class="mt-4 font-black text-slate-900">{{ module.title }}</h2><p class="mt-2 text-sm leading-6 text-slate-500">{{ module.text }}</p></Link>
        </section>

        <section class="brand-card overflow-hidden rounded-3xl">
          <div class="border-b border-slate-100 p-5 sm:p-6">
            <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
              <div>
                <h2 class="text-lg font-black text-slate-900">Pipeline seleksi calon tenant</h2>
                <p class="mt-1 text-sm text-slate-500">
                  Menampilkan {{ registrations.from || 0 }}–{{ registrations.to || 0 }} dari {{ registrations.total || 0 }} pendaftaran sesuai filter
                </p>
              </div>
              <div class="grid gap-2 sm:grid-cols-[minmax(16rem,1fr)_minmax(12rem,0.7fr)_auto]">
                <label class="relative block">
                  <span class="sr-only">Cari calon tenant</span>
                  <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 21-4.35-4.35m1.35-5.15a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z" /></svg>
                  <input v-model="filterForm.q" type="search" placeholder="Cari usaha, nama, atau email" class="w-full rounded-xl border-slate-200 py-2.5 pl-10 pr-4 text-sm" />
                </label>
                <label>
                  <span class="sr-only">Filter program</span>
                  <select v-model="filterForm.program" class="w-full rounded-xl border-slate-200 py-2.5 text-sm" @change="visit">
                    <option value="">Semua program</option>
                    <option v-for="program in programs" :key="program.id" :value="program.id">{{ program.nama_program }}</option>
                  </select>
                </label>
                <button v-if="hasCustomFilters" type="button" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50" @click="resetFilters">Reset</button>
              </div>
            </div>

            <div class="mt-5 flex gap-2 overflow-x-auto pb-1">
              <button
                v-for="item in statusFilters"
                :key="item.value"
                type="button"
                class="inline-flex shrink-0 items-center gap-2 rounded-xl border px-3.5 py-2 text-xs font-black transition"
                :class="filterForm.status === item.value ? 'border-brand-700 bg-brand-700 text-white shadow-sm' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-200 hover:bg-brand-50'"
                @click="setStatus(item.value)"
              >
                {{ item.label }}
                <span class="rounded-full px-2 py-0.5" :class="filterForm.status === item.value ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">{{ item.count }}</span>
              </button>
            </div>
          </div>

          <div v-if="!applicants.length" class="px-6 py-16 text-center">
            <p class="font-bold text-slate-700">Tidak ada pendaftaran sesuai filter</p>
            <p class="mt-1 text-sm text-slate-500">Ubah kata pencarian, program, atau status untuk melihat data lainnya.</p>
            <button v-if="hasCustomFilters" type="button" class="mt-4 rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-black text-white" @click="resetFilters">Tampilkan yang perlu diproses</button>
          </div>
          <div v-else class="divide-y divide-slate-100">
            <Link v-for="item in applicants" :key="item.id" :href="route('admin.registrations.show', item.id)" class="grid gap-3 px-5 py-4 transition hover:bg-brand-50/70 sm:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_auto] sm:items-center sm:px-6">
              <div class="min-w-0"><p class="truncate font-black text-slate-900">{{ item.nama_tenant }}</p><p class="mt-1 truncate text-sm text-slate-500">{{ item.user?.name }} · {{ item.user?.email }}</p></div>
              <div><p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Tahap saat ini</p><p class="mt-1 text-sm font-bold text-slate-700">{{ stageLabel[item.current_stage] || item.current_stage }}</p><p class="mt-0.5 truncate text-xs text-slate-500">{{ item.inkubis?.nama_program }}</p></div>
              <div class="flex items-center justify-between gap-3 sm:justify-end"><span class="inline-flex rounded-full px-3 py-1 text-xs font-bold ring-1 ring-inset" :class="statusClass(item.status)">{{ statusLabel[item.status] || item.status }}</span><span class="text-xl text-slate-400">›</span></div>
            </Link>
          </div>

          <div v-if="registrations.total" class="flex flex-col gap-3 border-t border-slate-100 bg-slate-50/70 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <label class="flex items-center gap-2 text-xs font-bold text-slate-500">
              Baris per halaman
              <select v-model="filterForm.perPage" class="rounded-lg border-slate-200 py-1.5 pl-3 pr-8 text-xs font-bold text-slate-700" @change="visit">
                <option :value="10">10</option>
                <option :value="25">25</option>
                <option :value="50">50</option>
              </select>
            </label>
            <div class="flex items-center justify-between gap-3 sm:justify-end">
              <Link v-if="registrations.prev_page_url" :href="registrations.prev_page_url" preserve-state preserve-scroll class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-black text-slate-700 hover:bg-slate-100">← Sebelumnya</Link>
              <span v-else class="cursor-not-allowed rounded-lg border border-slate-100 bg-slate-100 px-3 py-2 text-xs font-black text-slate-400">← Sebelumnya</span>
              <span class="text-xs font-bold text-slate-500">Halaman {{ registrations.current_page }} dari {{ registrations.last_page }}</span>
              <Link v-if="registrations.next_page_url" :href="registrations.next_page_url" preserve-state preserve-scroll class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-black text-slate-700 hover:bg-slate-100">Berikutnya →</Link>
              <span v-else class="cursor-not-allowed rounded-lg border border-slate-100 bg-slate-100 px-3 py-2 text-xs font-black text-slate-400">Berikutnya →</span>
            </div>
          </div>
        </section>
      </div>
    </main>
  </AuthenticatedLayout>
</template>
