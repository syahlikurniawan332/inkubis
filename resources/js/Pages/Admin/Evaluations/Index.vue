<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import InputError from '@/Components/InputError.vue'
import Modal from '@/Components/Modal.vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'

const props = defineProps({ programs: Array, templates: Array, evaluations: Array, totals: Object, filters: Object })
const modalOpen = ref(false)
const query = ref('')
const form = useForm({ program_id: '', tenant_id: '', template_key: '', phase: '', baseline_start: '', baseline_end: '', evaluation_start: new Date().toISOString().slice(0, 10), evaluation_end: '' })
const selectedProgram = computed(() => props.programs.find(program => Number(program.id) === Number(form.program_id)))
const selectedTemplate = computed(() => props.templates.find(template => template.key === form.template_key))
watch(() => form.program_id, () => { form.tenant_id = '' })
watch(() => form.template_key, () => { if (selectedTemplate.value) form.phase = selectedTemplate.value.default_phase })
const openCreate = (template = null) => { form.reset(); form.evaluation_start = new Date().toISOString().slice(0, 10); if (template) form.template_key = template.key; modalOpen.value = true }
const createEvaluation = () => form.post(route('admin.evaluations.store'), { onSuccess: () => { modalOpen.value = false; form.reset() } })
const setFilter = (key, value) => router.get(route('admin.evaluations.index'), { ...props.filters, [key]: value || undefined }, { preserveState: true, replace: true })
const filtered = computed(() => props.evaluations.filter(item => `${item.tenant} ${item.owner} ${item.program} ${item.template}`.toLowerCase().includes(query.value.toLowerCase())))
const statusLabel = { draft: 'Draf', submitted: 'Menunggu pemeriksaan', revision: 'Perlu perbaikan', finalized: 'Final' }
const statusClass = { draft: 'bg-slate-100 text-slate-700', submitted: 'bg-amber-100 text-amber-800', revision: 'bg-rose-100 text-rose-800', finalized: 'bg-emerald-100 text-emerald-800' }
</script>

<template>
  <Head title="Evaluasi Formal Tenant" />
  <AuthenticatedLayout>
    <main class="brand-page px-4 py-7 sm:px-8">
      <div class="mx-auto max-w-7xl space-y-6">
        <section class="brand-hero rounded-[2rem] p-6 sm:p-9">
          <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div><p class="brand-kicker text-xs">Monitoring dan evaluasi resmi</p><h1 class="mt-2 text-3xl font-black">Evaluasi Formal Tenant</h1><p class="mt-3 max-w-3xl text-sm leading-6 text-brand-100">Buka instrumen evaluasi berdasarkan fase program, periksa bukti per indikator, minta perbaikan, dan finalkan hasil dari satu tempat.</p></div>
            <button @click="openCreate()" class="rounded-xl bg-white px-5 py-3 text-sm font-black text-brand-950 shadow">+ Buka Evaluasi</button>
          </div>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
          <article v-for="card in [{label:'Total evaluasi',value:totals.all,color:'text-brand-700'},{label:'Menunggu pemeriksaan',value:totals.submitted,color:'text-amber-700'},{label:'Perlu perbaikan',value:totals.revision,color:'text-rose-700'},{label:'Sudah final',value:totals.finalized,color:'text-emerald-700'}]" :key="card.label" class="brand-card rounded-2xl p-5"><p class="text-xs font-black uppercase tracking-wide text-slate-400">{{ card.label }}</p><p class="mt-2 text-3xl font-black" :class="card.color">{{ card.value }}</p></article>
        </section>

        <section>
          <div class="mb-4"><p class="brand-section-kicker">Instrumen 2026</p><h2 class="mt-1 text-xl font-black text-slate-900">Empat kelompok evaluasi resmi</h2></div>
          <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <button v-for="template in templates" :key="template.key" @click="openCreate(template)" class="brand-card brand-card-interactive rounded-2xl p-5 text-left"><div class="flex items-center justify-between"><span class="brand-icon-tile h-10 w-10 rounded-xl font-black">{{ template.sections }}</span><span class="text-xl text-slate-300">＋</span></div><h3 class="mt-4 font-black text-slate-900">{{ template.short_title }}</h3><p class="mt-2 text-xs leading-5 text-slate-500">{{ template.description }}</p><p class="mt-4 text-xs font-bold text-brand-700">{{ template.default_phase }}</p></button>
          </div>
        </section>

        <section class="brand-card overflow-hidden rounded-3xl">
          <div class="grid gap-3 border-b border-slate-100 p-5 lg:grid-cols-[1fr_220px_180px_180px] lg:items-center sm:p-6">
            <div><h2 class="text-lg font-black text-slate-900">Daftar evaluasi tenant</h2><p class="mt-1 text-sm text-slate-500">{{ filtered.length }} evaluasi ditampilkan</p></div>
            <input v-model="query" type="search" placeholder="Cari tenant atau program" class="rounded-xl border-slate-200 text-sm" />
            <select :value="filters.program || ''" @change="setFilter('program', $event.target.value)" class="rounded-xl border-slate-200 text-sm"><option value="">Semua program</option><option v-for="program in programs" :key="program.id" :value="program.id">{{ program.name }}</option></select>
            <select :value="filters.status || ''" @change="setFilter('status', $event.target.value)" class="rounded-xl border-slate-200 text-sm"><option value="">Semua status</option><option v-for="(label, key) in statusLabel" :key="key" :value="key">{{ label }}</option></select>
          </div>
          <div v-if="filtered.length" class="divide-y divide-slate-100">
            <Link v-for="item in filtered" :key="item.id" :href="route('admin.evaluations.show', item.id)" class="grid gap-4 p-5 transition hover:bg-brand-50/60 lg:grid-cols-[1.2fr_1fr_1fr_170px_auto] lg:items-center sm:p-6">
              <div><p class="font-black text-slate-900">{{ item.tenant }}</p><p class="mt-1 text-xs text-slate-500">{{ item.owner || 'Pemilik belum terhubung' }} · {{ item.program }}</p></div>
              <div><p class="text-xs font-black uppercase tracking-wide text-slate-400">Instrumen</p><p class="mt-1 text-sm font-bold text-slate-700">{{ item.template }}</p></div>
              <div><p class="text-xs font-black uppercase tracking-wide text-slate-400">Periode</p><p class="mt-1 text-sm font-bold text-slate-700">{{ item.period || '-' }}</p><p class="text-xs text-slate-400">{{ item.phase }}</p></div>
              <div><div class="flex items-center justify-between text-xs font-bold text-slate-500"><span>Kelengkapan</span><span>{{ item.completion }}%</span></div><div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-brand-600" :style="{ width: `${item.completion}%` }" /></div></div>
              <span class="w-fit rounded-full px-3 py-1.5 text-xs font-black" :class="statusClass[item.status]">{{ statusLabel[item.status] }}</span>
            </Link>
          </div>
          <div v-else class="p-12 text-center"><p class="font-black text-slate-700">Belum ada evaluasi</p><p class="mt-1 text-sm text-slate-500">Buka evaluasi pertama untuk tenant dari tombol di atas.</p></div>
        </section>
      </div>
    </main>

    <Modal :show="modalOpen" max-width="3xl" :closeable="!form.processing" @close="modalOpen = false">
      <form @submit.prevent="createEvaluation">
        <header class="border-b border-slate-100 px-6 py-5"><p class="brand-section-kicker">Evaluasi baru</p><h2 class="mt-1 text-xl font-black text-slate-900">Buka instrumen untuk tenant</h2></header>
        <div class="grid gap-5 p-6 sm:grid-cols-2">
          <div><label class="text-sm font-black text-slate-800">Program</label><select v-model="form.program_id" required class="mt-2 w-full rounded-xl border-slate-200"><option value="">Pilih program</option><option v-for="program in programs" :key="program.id" :value="program.id">{{ program.name }}</option></select><InputError :message="form.errors.program_id" /></div>
          <div><label class="text-sm font-black text-slate-800">Tenant</label><select v-model="form.tenant_id" required :disabled="!selectedProgram" class="mt-2 w-full rounded-xl border-slate-200 disabled:bg-slate-50"><option value="">Pilih tenant</option><option v-for="tenant in selectedProgram?.tenants || []" :key="tenant.id" :value="tenant.id">{{ tenant.name }}</option></select><InputError :message="form.errors.tenant_id" /></div>
          <div class="sm:col-span-2"><label class="text-sm font-black text-slate-800">Instrumen</label><select v-model="form.template_key" required class="mt-2 w-full rounded-xl border-slate-200"><option value="">Pilih instrumen</option><option v-for="template in templates" :key="template.key" :value="template.key">{{ template.title }}</option></select><InputError :message="form.errors.template_key" /></div>
          <div class="sm:col-span-2"><label class="text-sm font-black text-slate-800">Fase evaluasi</label><input v-model="form.phase" required maxlength="80" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="form.errors.phase" /></div>
          <div><label class="text-sm font-black text-slate-800">Awal periode pembanding</label><input v-model="form.baseline_start" type="date" class="mt-2 w-full rounded-xl border-slate-200" /></div>
          <div><label class="text-sm font-black text-slate-800">Akhir periode pembanding</label><input v-model="form.baseline_end" type="date" class="mt-2 w-full rounded-xl border-slate-200" /></div>
          <div><label class="text-sm font-black text-slate-800">Mulai evaluasi</label><input v-model="form.evaluation_start" required type="date" class="mt-2 w-full rounded-xl border-slate-200" /></div>
          <div><label class="text-sm font-black text-slate-800">Selesai evaluasi</label><input v-model="form.evaluation_end" type="date" class="mt-2 w-full rounded-xl border-slate-200" /></div>
        </div>
        <footer class="flex justify-end gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4"><button type="button" @click="modalOpen = false" class="brand-button-secondary px-5 py-2.5 text-sm">Batal</button><button :disabled="form.processing" class="brand-button-primary px-5 py-2.5 text-sm disabled:opacity-50">Buka Evaluasi</button></footer>
      </form>
    </Modal>
  </AuthenticatedLayout>
</template>
