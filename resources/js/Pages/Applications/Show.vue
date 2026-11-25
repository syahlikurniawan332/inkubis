<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import InputError from '@/Components/InputError.vue'
import RegistrationDocumentRequirements from '@/Components/RegistrationDocumentRequirements.vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

const props = defineProps({
  registration: Object,
  documentRequirements: { type: Array, default: () => [] },
})
const order = ['documents', 'interview', 'field_validation']
const labels = { documents: 'Kelengkapan berkas', interview: 'Wawancara', field_validation: 'Validasi usaha', final_decision: 'Penetapan tenant' }
const stageMap = computed(() => Object.fromEntries((props.registration.stages || []).map(stage => [stage.stage, stage])))
const file = ref(null)
const revisionFileName = ref('')
const revision = useForm({ dokumen: null })
const submitRevision = () => {
  revision.dokumen = file.value?.files?.[0] || null
  revision.post(route('applications.documents.resubmit', props.registration.id), {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => { revisionFileName.value = '' },
  })
}
const selectRevisionFile = (event) => { revisionFileName.value = event.target.files?.[0]?.name || '' }
const markerClass = (stage) => ({ passed: 'bg-emerald-600 text-white', failed: 'bg-red-600 text-white', revision_required: 'bg-amber-500 text-white', scheduled: 'bg-blue-600 text-white', in_progress: 'bg-blue-600 text-white' }[stage?.status] || 'bg-slate-100 text-slate-500')
</script>

<template>
  <Head title="Progres Pendaftaran" />
  <AuthenticatedLayout>
    <main class="min-h-screen bg-slate-50 px-4 py-7 sm:px-8">
      <div v-if="registration.status === 'accepted'" class="mx-auto max-w-3xl py-6 sm:py-12">
        <section class="overflow-hidden rounded-3xl border border-emerald-200 bg-white shadow-xl">
          <div class="bg-gradient-to-br from-emerald-900 via-emerald-800 to-teal-600 px-6 py-10 text-center text-white sm:px-10 sm:py-14">
            <span class="mx-auto inline-flex h-20 w-20 items-center justify-center rounded-full bg-white text-4xl font-black text-emerald-700 shadow-lg ring-8 ring-white/15">✓</span>
            <p class="mt-6 text-xs font-black uppercase tracking-[0.2em] text-emerald-200">Seleksi selesai</p>
            <h1 class="mx-auto mt-2 max-w-2xl text-3xl font-black leading-tight sm:text-4xl">Selamat, Anda resmi menjadi Tenant Inkubis</h1>
            <p class="mt-4 text-sm leading-6 text-emerald-100 sm:text-base"><strong>{{ registration.nama_tenant }}</strong> telah diterima pada program <strong>{{ registration.inkubis?.nama_program }}</strong>.</p>
          </div>

          <div class="p-6 sm:p-10">
            <div class="grid gap-3 sm:grid-cols-4">
              <div v-for="stageName in [...order, 'final_decision']" :key="stageName" class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4 text-center">
                <span class="mx-auto inline-flex h-8 w-8 items-center justify-center rounded-full bg-emerald-600 text-sm font-black text-white">✓</span>
                <p class="mt-2 text-xs font-black text-emerald-950">{{ labels[stageName] }}</p>
                <p class="mt-1 text-[11px] font-bold text-emerald-700">Lulus</p>
              </div>
            </div>

            <div class="mt-7 rounded-2xl bg-slate-50 p-5 text-sm leading-6 text-slate-600">
              <p><strong class="text-slate-900">Akses tenant sudah aktif.</strong> Lengkapi profil usaha, lihat materi, dan lanjutkan kegiatan inkubasi melalui dashboard tenant.</p>
              <p class="mt-2 text-xs text-slate-500">Anda tidak akan dialihkan otomatis agar hasil seleksi ini dapat dibaca terlebih dahulu.</p>
            </div>

            <Link :href="route('tenant.dashboard')" class="mt-7 flex w-full items-center justify-center rounded-2xl bg-emerald-700 px-6 py-4 text-base font-black text-white shadow-lg shadow-emerald-200 transition hover:bg-emerald-800">Lanjut ke Dashboard Tenant →</Link>
          </div>
        </section>
      </div>

      <div v-else class="mx-auto max-w-6xl space-y-6">
      <Link :href="route('welcome')" class="text-sm font-bold text-emerald-700">← Kembali ke beranda</Link>
      <section class="rounded-3xl bg-gradient-to-br from-emerald-900 to-teal-700 p-6 text-white shadow-xl sm:p-8"><p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-200">Pendaftaran saya</p><div class="mt-2 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"><div><h1 class="text-2xl font-black sm:text-3xl">{{ registration.inkubis?.nama_program }}</h1><p class="mt-2 text-sm text-emerald-100">{{ registration.nama_tenant }} · #INK-{{ String(registration.id).padStart(5, '0') }}</p></div><span class="w-fit rounded-full bg-white/15 px-4 py-2 text-sm font-bold ring-1 ring-white/30">{{ registration.status === 'in_review' ? 'Dalam proses seleksi' : registration.status === 'awaiting_final' ? 'Menunggu penetapan' : registration.status === 'accepted' ? 'Diterima sebagai tenant' : 'Pendaftaran ditolak' }}</span></div></section>

      <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7"><div class="grid gap-0 sm:grid-cols-4"><div v-for="(stageName, index) in [...order, 'final_decision']" :key="stageName" class="relative flex gap-3 pb-6 sm:block sm:pb-0 sm:text-center"><div v-if="index" class="absolute left-[17px] top-[-24px] h-6 w-0.5 bg-slate-200 sm:left-auto sm:right-1/2 sm:top-[17px] sm:h-0.5 sm:w-full"/><span class="relative z-10 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-black" :class="stageName === 'final_decision' ? (registration.current_stage === 'final_decision' ? 'bg-blue-600 text-white' : registration.status === 'accepted' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-500') : markerClass(stageMap[stageName])">{{ stageMap[stageName]?.status === 'passed' || (stageName === 'final_decision' && registration.status === 'accepted') ? '✓' : index + 1 }}</span><div class="sm:mt-3"><p class="text-sm font-black text-slate-800">{{ labels[stageName] }}</p><p class="mt-1 text-xs text-slate-500">{{ stageName === 'final_decision' ? registration.status : stageMap[stageName]?.status }}</p></div></div></div></section>

      <div class="grid gap-6 lg:grid-cols-[minmax(0,1.35fr)_minmax(280px,.65fr)]">
        <section class="space-y-5">
          <article v-if="registration.status === 'rejected'" class="rounded-3xl border border-red-200 bg-red-50 p-6"><h2 class="text-xl font-black text-red-950">Pendaftaran belum dapat diterima</h2><p class="mt-2 text-sm leading-6 text-red-900">{{ registration.rejection_reason }}</p></article>
          <article v-else class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm"><p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">Tahap aktif</p><h2 class="mt-2 text-xl font-black text-slate-900">{{ labels[registration.current_stage] }}</h2>
            <template v-if="registration.current_stage === 'documents'">
              <p class="mt-2 text-sm leading-6 text-slate-600">Super Admin sedang memeriksa formulir dan paket berkas pendaftaran Anda.</p>
              <p class="mt-3 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-700"><strong>Berkas saat ini:</strong> {{ registration.dokumen_original_name || 'Paket berkas pendaftaran' }}</p>
              <RegistrationDocumentRequirements class="mt-5" :requirements="documentRequirements" compact />
              <div v-if="stageMap.documents?.status === 'revision_required'" class="mt-5 rounded-2xl border border-amber-300 bg-amber-50 p-5">
                <p class="text-xs font-black uppercase tracking-[0.16em] text-amber-700">Tindakan diperlukan</p>
                <h3 class="mt-1 text-lg font-black text-amber-950">Perbaikan paket berkas pendaftaran</h3>
                <div class="mt-4 rounded-xl bg-white p-4 ring-1 ring-amber-200"><p class="text-xs font-black uppercase tracking-wide text-amber-700">Catatan perbaikan dari Super Admin</p><p class="mt-2 whitespace-pre-wrap text-sm font-semibold leading-6 text-amber-950">{{ stageMap.documents.public_notes }}</p></div>
                <form class="mt-5" @submit.prevent="submitRevision">
                  <label for="revision-document" class="block text-sm font-black text-slate-900">Unggah Berkas Perbaikan <span class="text-red-600">(Wajib)</span></label>
                  <p class="mt-1 text-xs leading-5 text-slate-600">Unggah kembali seluruh paket berkas, bukan hanya halaman yang diperbaiki. PDF, Word, atau Excel; maksimal 10 MB.</p>
                  <input id="revision-document" ref="file" required type="file" accept=".pdf,.doc,.docx,.xls,.xlsx" class="mt-3 block w-full rounded-xl border border-amber-200 bg-white text-sm" @change="selectRevisionFile" />
                  <p v-if="revisionFileName" class="mt-3 rounded-xl bg-white p-3 text-sm text-amber-950 ring-1 ring-amber-200"><strong>Berkas baru:</strong> {{ revisionFileName }}</p>
                  <InputError :message="revision.errors.dokumen" />
                  <button :disabled="revision.processing" class="mt-4 rounded-xl bg-amber-700 px-5 py-3 text-sm font-black text-white disabled:opacity-50">{{ revision.processing ? 'Mengirim...' : 'Kirim berkas perbaikan' }}</button>
                </form>
              </div>
            </template>
            <template v-else-if="registration.current_stage === 'interview'"><p class="mt-2 text-sm text-slate-600">{{ stageMap.interview?.status === 'scheduled' ? 'Jadwal wawancara Anda sudah tersedia.' : 'Jadwal wawancara sedang disiapkan.' }}</p><div v-if="stageMap.interview?.status === 'scheduled'" class="mt-5 grid gap-3 rounded-2xl bg-blue-50 p-5 text-sm text-blue-950"><p><span class="text-blue-600">Waktu</span><br><strong>{{ stageMap.interview.scheduled_at }}</strong></p><p><span class="text-blue-600">Lokasi</span><br><strong>{{ stageMap.interview.location }}</strong></p><p v-if="stageMap.interview.public_notes">{{ stageMap.interview.public_notes }}</p></div></template>
            <template v-else-if="registration.current_stage === 'field_validation'"><p class="mt-2 text-sm text-slate-600">{{ stageMap.field_validation?.status === 'scheduled' ? 'Kunjungan validasi usaha sudah dijadwalkan.' : 'Super Admin sedang menyiapkan jadwal kunjungan.' }}</p><div v-if="stageMap.field_validation?.status === 'scheduled'" class="mt-5 grid gap-3 rounded-2xl bg-blue-50 p-5 text-sm text-blue-950"><p><span class="text-blue-600">Waktu</span><br><strong>{{ stageMap.field_validation.scheduled_at }}</strong></p><p><span class="text-blue-600">Alamat</span><br><strong>{{ stageMap.field_validation.location }}</strong></p><p v-if="stageMap.field_validation.public_notes">{{ stageMap.field_validation.public_notes }}</p></div></template>
            <template v-else><p class="mt-2 text-sm leading-6 text-slate-600">Semua tahap seleksi telah lulus. Super Admin sedang menyiapkan penetapan dan persetujuan akhir.</p></template>
          </article>
        </section>
        <aside class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm"><h2 class="font-black text-slate-900">Aktivitas terbaru</h2><div class="mt-5 space-y-5"><div v-for="history in registration.histories" :key="history.id" class="border-l-2 border-emerald-200 pl-4"><p class="text-sm font-bold leading-5 text-slate-800">{{ history.description }}</p><p class="mt-1 text-xs text-slate-400">{{ history.created_at }}</p></div></div></aside>
      </div>
      </div>
    </main>
  </AuthenticatedLayout>
</template>
