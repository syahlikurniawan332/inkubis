<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import FormalEvaluationForm from '@/Components/FormalEvaluationForm.vue'
import InputError from '@/Components/InputError.vue'
import { Head, Link, useForm } from '@inertiajs/vue3'

const props = defineProps({ evaluation: Object })
const reviewForm = useForm({ status: 'finalized', review_notes: props.evaluation.review_notes ?? '', conclusion: props.evaluation.conclusion ?? '' })
const review = (status) => {
  reviewForm.status = status
  if (status === 'revision' && !reviewForm.review_notes) return
  if (status === 'finalized' && !reviewForm.conclusion) return
  reviewForm.patch(route('admin.evaluations.review', props.evaluation.id), { preserveScroll: true })
}
const statusLabel = { draft: 'Draf', submitted: 'Menunggu pemeriksaan', revision: 'Perlu perbaikan', finalized: 'Final' }
const statusClass = { draft: 'bg-slate-100 text-slate-700', submitted: 'bg-amber-100 text-amber-800', revision: 'bg-rose-100 text-rose-800', finalized: 'bg-emerald-100 text-emerald-800' }
</script>

<template>
  <Head :title="`Evaluasi ${evaluation.tenant.name}`" />
  <AuthenticatedLayout>
    <main class="brand-page px-4 py-7 sm:px-8 print:bg-white print:p-0">
      <div class="mx-auto max-w-7xl space-y-6 print:max-w-none">
        <div class="print:hidden"><Link :href="route('admin.evaluations.index')" class="text-sm font-black text-indigo-700">← Kembali ke daftar evaluasi</Link></div>
        <section class="brand-hero rounded-[2rem] p-6 sm:p-8 print:rounded-none print:bg-white print:p-0 print:text-black print:shadow-none">
          <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">
            <div><p class="text-xs font-black uppercase tracking-[0.18em] text-indigo-200 print:text-slate-500">Evaluasi formal tenant</p><h1 class="mt-2 text-2xl font-black sm:text-3xl">{{ evaluation.template.title }}</h1><p class="mt-3 text-sm text-indigo-100 print:text-slate-600">{{ evaluation.tenant.name }} · {{ evaluation.program.name }}</p><div class="mt-4 flex flex-wrap gap-2 text-xs font-bold"><span class="rounded-full bg-white/10 px-3 py-1.5 print:border print:border-slate-300">{{ evaluation.phase }}</span><span class="rounded-full bg-white/10 px-3 py-1.5 print:border print:border-slate-300">{{ evaluation.evaluation_start }} – {{ evaluation.evaluation_end || 'berjalan' }}</span></div></div>
            <div class="flex flex-wrap items-center gap-3"><span class="rounded-full px-3 py-1.5 text-xs font-black" :class="statusClass[evaluation.status]">{{ statusLabel[evaluation.status] }}</span><button @click="window.print()" class="print:hidden rounded-xl border border-white/30 px-4 py-2.5 text-sm font-black">Cetak / Simpan PDF</button></div>
          </div>
        </section>

        <FormalEvaluationForm :evaluation="evaluation" :save-route="route('admin.evaluations.update', evaluation.id)" admin-mode />

        <section v-if="evaluation.status !== 'finalized'" class="print:hidden rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
          <p class="text-xs font-black uppercase tracking-[0.16em] text-violet-700">Keputusan Super Admin</p><h2 class="mt-1 text-xl font-black text-slate-900">Tinjau dan finalkan evaluasi</h2><p class="mt-2 text-sm text-slate-500">Simpan perubahan form terlebih dahulu. Catatan wajib jika evaluasi dikembalikan, sedangkan kesimpulan wajib sebelum final.</p>
          <div class="mt-5 grid gap-5 lg:grid-cols-2"><div><label class="text-sm font-black text-slate-800">Catatan perbaikan</label><textarea v-model="reviewForm.review_notes" rows="5" class="mt-2 w-full rounded-xl border-slate-200" placeholder="Jelaskan data atau bukti yang perlu diperbaiki..." /><InputError :message="reviewForm.errors.review_notes" /></div><div><label class="text-sm font-black text-slate-800">Kesimpulan final</label><textarea v-model="reviewForm.conclusion" rows="5" class="mt-2 w-full rounded-xl border-slate-200" placeholder="Ringkas hasil akhir evaluasi tenant..." /><InputError :message="reviewForm.errors.conclusion" /></div></div>
          <div class="mt-5 flex flex-col justify-end gap-3 sm:flex-row"><button :disabled="reviewForm.processing || !reviewForm.review_notes" @click="review('revision')" class="rounded-xl border border-rose-300 bg-rose-50 px-5 py-3 text-sm font-black text-rose-700 disabled:opacity-40">Minta Perbaikan</button><button :disabled="reviewForm.processing || !reviewForm.conclusion" @click="review('finalized')" class="rounded-xl bg-emerald-700 px-5 py-3 text-sm font-black text-white disabled:opacity-40">Finalkan Evaluasi</button></div>
        </section>

        <section class="hidden border-t border-slate-400 pt-8 text-sm print:block"><div class="grid grid-cols-3 gap-8 text-center"><div><p>Disusun dan diverifikasi oleh</p><p class="mt-16 font-bold">Super Admin INBIS</p></div><div><p>Disetujui oleh</p><p class="mt-16 font-bold">{{ evaluation.tenant.owner || 'Pemilik Tenant' }}</p></div><div><p>Mengetahui</p><p class="mt-16 font-bold">Ketua Tim Inkubator Bisnis BDI Medan</p></div></div></section>
      </div>
    </main>
  </AuthenticatedLayout>
</template>

<style>
@media print {
  @page { size: A4 portrait; margin: 14mm; }
  nav, aside { display: none !important; }
  textarea, input, select { border: 0 !important; padding-left: 0 !important; color: #0f172a !important; opacity: 1 !important; }
  section { break-inside: avoid; box-shadow: none !important; }
}
</style>
