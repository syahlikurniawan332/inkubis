<script setup>
import InputError from '@/Components/InputError.vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

const props = defineProps({
  evaluation: { type: Object, required: true },
  saveRoute: { type: String, required: true },
  submitRoute: { type: String, default: '' },
  adminMode: { type: Boolean, default: false },
})

const clone = (value) => JSON.parse(JSON.stringify(value ?? {}))
const form = useForm({
  answers: clone(props.evaluation.answers),
  main_findings: props.evaluation.main_findings ?? '',
  obstacles: props.evaluation.obstacles ?? '',
  follow_up: props.evaluation.follow_up ?? '',
  conclusion: props.evaluation.conclusion ?? '',
})
const submitForm = useForm({})
const evidenceForm = useForm({ section_key: '', label: '', file: null })
const activeSection = ref(props.evaluation.template.sections[0]?.key)
const fileInputs = ref({})

const editable = computed(() => props.adminMode
  ? props.evaluation.status !== 'finalized'
  : ['draft', 'revision'].includes(props.evaluation.status))
const statusLabel = { draft: 'Draf', submitted: 'Menunggu pemeriksaan', revision: 'Perlu perbaikan', finalized: 'Final' }

const save = () => form.put(props.saveRoute, { preserveScroll: true })
const submitEvaluation = () => {
  if (!props.submitRoute || !confirm('Ajukan evaluasi kepada Super Admin? Setelah diajukan, data tidak dapat diubah sampai dikembalikan untuk revisi.')) return
  submitForm.post(props.submitRoute, { preserveScroll: true })
}
const addRow = (field) => {
  if (!Array.isArray(form.answers[field.key])) form.answers[field.key] = []
  form.answers[field.key].push(Object.fromEntries(field.columns.map(column => [column.key, ''])))
}
const removeRow = (field, index) => form.answers[field.key].splice(index, 1)
const evidencesFor = (section) => props.evaluation.evidences.filter(item => item.section_key === section.key)
const uploadEvidence = (section) => {
  const file = fileInputs.value[section.key]?.files?.[0]
  if (!file) return
  evidenceForm.section_key = section.key
  evidenceForm.label = section.evidence_title
  evidenceForm.file = file
  evidenceForm.post(route('formal-evaluations.evidences.store', props.evaluation.id), {
    preserveScroll: true,
    forceFormData: true,
    onSuccess: () => {
      evidenceForm.reset()
      if (fileInputs.value[section.key]) fileInputs.value[section.key].value = ''
    },
  })
}
const deleteEvidence = (evidence) => {
  if (confirm(`Hapus bukti ${evidence.name}?`)) router.delete(route('formal-evaluations.evidences.destroy', evidence.id), { preserveScroll: true })
}
const inputType = (type) => ['number', 'currency', 'percentage'].includes(type) ? 'number' : 'text'
</script>

<template>
  <div class="grid gap-6 xl:grid-cols-[260px_minmax(0,1fr)]">
    <aside class="print:hidden xl:sticky xl:top-6 xl:self-start">
      <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
        <p class="px-2 text-xs font-black uppercase tracking-[0.16em] text-slate-400">Bagian evaluasi</p>
        <nav class="mt-3 space-y-1">
          <button v-for="(section, index) in evaluation.template.sections" :key="section.key" type="button" @click="activeSection = section.key; document.getElementById(`section-${section.key}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' })" class="flex w-full items-center gap-3 rounded-2xl px-3 py-3 text-left text-sm font-bold transition" :class="activeSection === section.key ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-slate-50'">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs" :class="activeSection === section.key ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-500'">{{ index + 1 }}</span>
            <span>{{ section.title }}</span>
          </button>
        </nav>
        <div class="mt-4 rounded-2xl bg-slate-50 p-4">
          <div class="flex items-center justify-between text-xs font-bold text-slate-500"><span>Kelengkapan</span><span>{{ evaluation.completion }}%</span></div>
          <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-200"><div class="h-full rounded-full bg-emerald-600" :style="{ width: `${evaluation.completion}%` }" /></div>
        </div>
      </div>
    </aside>

    <form class="space-y-6" @submit.prevent="save">
      <section v-if="evaluation.review_notes" class="print:hidden rounded-2xl border border-rose-200 bg-rose-50 p-5">
        <p class="text-xs font-black uppercase tracking-wide text-rose-700">Catatan perbaikan</p>
        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-rose-900">{{ evaluation.review_notes }}</p>
      </section>

      <section v-for="section in evaluation.template.sections" :id="`section-${section.key}`" :key="section.key" class="scroll-mt-6 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
        <header class="border-b border-slate-100 bg-slate-50/80 p-5 sm:p-7">
          <p class="text-xs font-black uppercase tracking-[0.16em] text-emerald-700">Instrumen evaluasi</p>
          <h2 class="mt-1 text-xl font-black text-slate-900">{{ section.title }}</h2>
          <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-500">{{ section.description }}</p>
        </header>
        <div class="grid gap-5 p-5 sm:grid-cols-2 sm:p-7">
          <div v-for="field in section.fields" :key="field.key" :class="field.type === 'repeater' || field.type === 'textarea' || field.type === 'multiselect' ? 'sm:col-span-2' : ''">
            <label class="text-sm font-black text-slate-800">{{ field.label }}</label>
            <p v-if="field.help" class="mt-1 text-xs text-slate-500">{{ field.help }}</p>

            <textarea v-if="field.type === 'textarea'" v-model="form.answers[field.key]" :disabled="!editable" rows="4" class="mt-2 w-full rounded-xl border-slate-200 text-sm disabled:bg-slate-50" />
            <select v-else-if="field.type === 'select'" v-model="form.answers[field.key]" :disabled="!editable" class="mt-2 w-full rounded-xl border-slate-200 text-sm disabled:bg-slate-50">
              <option value="">Pilih hasil</option><option v-for="option in field.options" :key="option" :value="option">{{ option }}</option>
            </select>
            <div v-else-if="field.type === 'multiselect'" class="mt-2 grid gap-2 rounded-2xl border border-slate-200 p-4 sm:grid-cols-2">
              <label v-for="option in field.options" :key="option" class="flex items-start gap-3 text-sm text-slate-700"><input v-model="form.answers[field.key]" :disabled="!editable" type="checkbox" :value="option" class="mt-0.5 rounded border-slate-300 text-emerald-600" /><span>{{ option }}</span></label>
            </div>
            <div v-else-if="field.type === 'repeater'" class="mt-3 overflow-hidden rounded-2xl border border-slate-200">
              <div class="overflow-x-auto">
                <table class="min-w-full">
                  <thead class="bg-slate-50 text-left text-xs font-black uppercase tracking-wide text-slate-500"><tr><th class="w-10 px-3 py-3">No.</th><th v-for="column in field.columns" :key="column.key" class="min-w-40 px-3 py-3">{{ column.label }}</th><th v-if="editable" class="w-12 px-3 py-3"></th></tr></thead>
                  <tbody class="divide-y divide-slate-100">
                    <tr v-for="(row, rowIndex) in form.answers[field.key]" :key="rowIndex">
                      <td class="px-3 py-3 text-xs font-bold text-slate-400">{{ rowIndex + 1 }}</td>
                      <td v-for="column in field.columns" :key="column.key" class="px-2 py-2">
                        <select v-if="column.type === 'select'" v-model="row[column.key]" :disabled="!editable" class="w-full rounded-lg border-slate-200 py-2 text-sm disabled:bg-slate-50"><option value="">Pilih</option><option v-for="option in column.options" :key="option" :value="option">{{ option }}</option></select>
                        <input v-else v-model="row[column.key]" :disabled="!editable" :type="inputType(column.type)" min="0" step="0.01" class="w-full rounded-lg border-slate-200 py-2 text-sm disabled:bg-slate-50" />
                      </td>
                      <td v-if="editable" class="px-2 py-2"><button type="button" @click="removeRow(field, rowIndex)" class="rounded-lg p-2 text-rose-600 hover:bg-rose-50" aria-label="Hapus baris">×</button></td>
                    </tr>
                    <tr v-if="!form.answers[field.key]?.length"><td :colspan="field.columns.length + 2" class="px-4 py-8 text-center text-sm text-slate-400">Belum ada data.</td></tr>
                  </tbody>
                </table>
              </div>
              <button v-if="editable" type="button" @click="addRow(field)" class="m-3 rounded-xl border border-dashed border-emerald-300 px-4 py-2 text-xs font-black text-emerald-700">+ Tambah baris</button>
            </div>
            <div v-else class="relative mt-2">
              <input v-model="form.answers[field.key]" :disabled="!editable" :type="inputType(field.type)" min="0" step="0.01" class="w-full rounded-xl border-slate-200 text-sm disabled:bg-slate-50" :class="field.unit ? 'pr-20' : ''" />
              <span v-if="field.unit" class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-xs font-bold text-slate-400">{{ field.unit }}</span>
            </div>
          </div>
        </div>

        <div class="print:hidden border-t border-slate-100 bg-amber-50/60 p-5 sm:p-7">
          <p class="text-xs font-black uppercase tracking-[0.14em] text-amber-700">Bukti pendukung</p>
          <h3 class="mt-1 font-black text-slate-900">{{ section.evidence_title }}</h3>
          <div v-if="editable" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center">
            <input :ref="el => { if (el) fileInputs[section.key] = el }" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.webp" class="block w-full text-sm text-slate-600" />
            <button type="button" :disabled="evidenceForm.processing" @click="uploadEvidence(section)" class="shrink-0 rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-black text-white disabled:opacity-50">Unggah bukti</button>
          </div>
          <InputError :message="evidenceForm.errors.file" class="mt-2" />
          <div v-if="evidencesFor(section).length" class="mt-4 grid gap-2 sm:grid-cols-2">
            <div v-for="evidence in evidencesFor(section)" :key="evidence.id" class="flex items-center justify-between gap-3 rounded-xl border border-amber-200 bg-white p-3"><div class="min-w-0"><p class="truncate text-sm font-bold text-slate-800">{{ evidence.name }}</p><p class="text-xs text-slate-400">{{ evidence.size }}</p></div><div class="flex gap-2"><a :href="route('formal-evaluations.evidences.file', { evidence: evidence.id, preview: 1 })" target="_blank" class="text-xs font-black text-emerald-700">Buka</a><button v-if="editable" type="button" @click="deleteEvidence(evidence)" class="text-xs font-black text-rose-700">Hapus</button></div></div>
          </div>
        </div>
      </section>

      <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
        <header class="border-b border-slate-100 p-5 sm:p-7"><p class="text-xs font-black uppercase tracking-[0.16em] text-indigo-700">Kesimpulan umum</p><h2 class="mt-1 text-xl font-black text-slate-900">Temuan dan tindak lanjut</h2></header>
        <div class="grid gap-5 p-5 sm:p-7 lg:grid-cols-2">
          <div><label class="text-sm font-black text-slate-800">Temuan utama</label><textarea v-model="form.main_findings" :disabled="!editable" rows="5" class="mt-2 w-full rounded-xl border-slate-200 disabled:bg-slate-50" /></div>
          <div><label class="text-sm font-black text-slate-800">Kendala</label><textarea v-model="form.obstacles" :disabled="!editable" rows="5" class="mt-2 w-full rounded-xl border-slate-200 disabled:bg-slate-50" /></div>
          <div><label class="text-sm font-black text-slate-800">Tindak lanjut</label><textarea v-model="form.follow_up" :disabled="!editable" rows="5" class="mt-2 w-full rounded-xl border-slate-200 disabled:bg-slate-50" /></div>
          <div><label class="text-sm font-black text-slate-800">Kesimpulan hasil evaluasi</label><textarea v-model="form.conclusion" :disabled="!editable" rows="5" class="mt-2 w-full rounded-xl border-slate-200 disabled:bg-slate-50" /></div>
        </div>
      </section>

      <div class="print:hidden flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between">
        <div><p class="text-sm font-black text-slate-800">Status: {{ statusLabel[evaluation.status] }}</p><InputError :message="form.errors.answers || form.errors.evaluation || submitForm.errors.evaluation" /></div>
        <div v-if="editable" class="flex flex-col gap-2 sm:flex-row"><button :disabled="form.processing" class="rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-black text-slate-700 disabled:opacity-50">{{ form.processing ? 'Menyimpan...' : 'Simpan draf' }}</button><button v-if="submitRoute && !adminMode" type="button" :disabled="submitForm.processing" @click="submitEvaluation" class="rounded-xl bg-emerald-700 px-5 py-3 text-sm font-black text-white disabled:opacity-50">Ajukan evaluasi</button></div>
      </div>
    </form>
  </div>
</template>
