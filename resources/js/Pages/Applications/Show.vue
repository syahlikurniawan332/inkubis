<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import InputError from '@/Components/InputError.vue'
import MeetingScheduleCard from '@/Components/MeetingScheduleCard.vue'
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
const selectionStages = [...order, 'final_decision']
const activeStageIndex = computed(() => Math.max(0, selectionStages.indexOf(props.registration.current_stage)))
const progressPercent = computed(() => Math.max(8, Math.round((activeStageIndex.value / (selectionStages.length - 1)) * 100)))
const completedStages = computed(() => order.filter(stage => stageMap.value[stage]?.status === 'passed').length)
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
const markerClass = (stage) => ({ passed: 'bg-brand-600 text-white shadow-md shadow-brand-200', failed: 'bg-red-600 text-white shadow-md shadow-red-200', revision_required: 'bg-amber-500 text-white shadow-md shadow-amber-200', scheduled: 'bg-sky-600 text-white shadow-md shadow-sky-200', in_progress: 'bg-brand-700 text-white shadow-md shadow-brand-200' }[stage?.status] || 'bg-slate-100 text-slate-500 ring-1 ring-slate-200')
const stageStatusLabel = (stageName) => {
  if (stageName === 'final_decision') {
    return props.registration.status === 'awaiting_final' ? 'Menunggu penetapan' : props.registration.status === 'accepted' ? 'Diterima' : 'Belum dimulai'
  }

  return ({
    passed: 'Selesai',
    failed: 'Tidak lulus',
    revision_required: 'Perlu perbaikan',
    scheduled: 'Sudah dijadwalkan',
    in_progress: 'Sedang diperiksa',
    pending: 'Menunggu giliran',
  })[stageMap.value[stageName]?.status] || 'Menunggu giliran'
}
const isStagePassed = (stageName) => stageName === 'final_decision'
  ? props.registration.status === 'accepted'
  : stageMap.value[stageName]?.status === 'passed'
const formatHistoryDate = (value) => {
  if (!value) return ''
  const normalized = String(value).replace(/\.(\d{3})\d*Z$/, '.$1Z')
  const date = new Date(normalized)
  if (Number.isNaN(date.getTime())) return value
  return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(date)
}
</script>

<template>
  <Head title="Progres Pendaftaran" />
  <AuthenticatedLayout>
    <main class="brand-page px-4 py-7 sm:px-8">
      <div v-if="registration.status === 'accepted'" class="mx-auto max-w-3xl py-6 sm:py-12">
        <section class="overflow-hidden rounded-3xl border border-emerald-200 bg-white shadow-xl">
          <div class="brand-hero px-6 py-10 text-center sm:px-10 sm:py-14">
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

      <div v-else class="mx-auto max-w-6xl space-y-5 sm:space-y-6">
        <Link :href="route('welcome')" class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-sm font-bold text-brand-800 shadow-sm ring-1 ring-slate-200 transition hover:bg-brand-50">
          <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 11.5 12 4l9 7.5M5.5 10v9.5h13V10M9.5 19.5v-6h5v6" /></svg>
          Kembali ke beranda
        </Link>

        <section class="brand-hero relative overflow-hidden rounded-[2rem] px-6 py-7 sm:px-9 sm:py-9">
          <div class="pointer-events-none absolute -right-16 -top-20 h-64 w-64 rounded-full border-[36px] border-white/10" />
          <div class="pointer-events-none absolute bottom-5 right-8 grid grid-cols-7 gap-2 opacity-20" aria-hidden="true"><i v-for="dot in 28" :key="dot" class="h-1 w-1 rounded-full bg-white" /></div>
          <div class="relative grid gap-7 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
            <div class="flex gap-4 sm:gap-5">
              <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/15 text-white ring-1 ring-white/25 backdrop-blur sm:h-16 sm:w-16">
                <svg class="h-7 w-7 sm:h-8 sm:w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 7v5l3.2 2M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
              </span>
              <div class="min-w-0">
                <p class="brand-kicker text-xs">Pendaftaran saya</p>
                <h1 class="mt-2 text-2xl font-black leading-tight text-white sm:text-3xl">{{ registration.inkubis?.nama_program }}</h1>
                <p class="mt-2 text-sm font-medium text-brand-100 sm:text-base">{{ registration.nama_tenant }}</p>
              </div>
            </div>

            <div class="flex flex-wrap gap-2 lg:max-w-sm lg:justify-end">
              <span class="inline-flex items-center gap-2 rounded-full bg-amber-300/95 px-4 py-2 text-sm font-black text-amber-950 shadow-sm">
                <span class="h-2 w-2 animate-pulse rounded-full bg-amber-700" />
                {{ registration.status === 'in_review' ? 'Dalam proses seleksi' : registration.status === 'awaiting_final' ? 'Menunggu penetapan' : 'Pendaftaran ditolak' }}
              </span>
              <span class="rounded-full bg-white/10 px-4 py-2 text-sm font-bold text-white ring-1 ring-white/20">#INK-{{ String(registration.id).padStart(5, '0') }}</span>
            </div>
          </div>

          <div class="relative mt-7 grid gap-3 border-t border-white/15 pt-5 sm:grid-cols-3">
            <div class="rounded-2xl bg-white/10 px-4 py-3 ring-1 ring-white/15 backdrop-blur-sm"><p class="text-xs font-bold uppercase tracking-wider text-brand-100">Tahap saat ini</p><p class="mt-1 text-sm font-black text-white">{{ labels[registration.current_stage] }}</p></div>
            <div class="rounded-2xl bg-white/10 px-4 py-3 ring-1 ring-white/15 backdrop-blur-sm"><p class="text-xs font-bold uppercase tracking-wider text-brand-100">Progres seleksi</p><p class="mt-1 text-sm font-black text-white">Tahap {{ activeStageIndex + 1 }} dari 4</p></div>
            <div class="rounded-2xl bg-white/10 px-4 py-3 ring-1 ring-white/15 backdrop-blur-sm"><p class="text-xs font-bold uppercase tracking-wider text-brand-100">Tahap selesai</p><p class="mt-1 text-sm font-black text-white">{{ completedStages }} tahap terverifikasi</p></div>
          </div>
        </section>

        <section class="brand-card rounded-3xl p-5 sm:p-6">
          <div class="flex items-center justify-between gap-4">
            <h2 class="text-lg font-black text-slate-950">Progres seleksi</h2>
            <p class="text-sm font-semibold text-brand-700">Tahap {{ activeStageIndex + 1 }} dari 4</p>
          </div>

          <div class="relative mt-5">
            <div class="absolute left-4 top-4 h-[calc(100%-2rem)] w-0.5 bg-slate-200 sm:left-[12.5%] sm:right-[12.5%] sm:top-4 sm:h-0.5 sm:w-auto">
              <div class="h-full rounded-full bg-gradient-to-b from-brand-600 to-sky-500 transition-all sm:bg-gradient-to-r" :style="{ width: `${progressPercent}%` }" />
            </div>
            <div class="relative grid gap-4 sm:grid-cols-4 sm:gap-3">
              <div v-for="(stageName, index) in selectionStages" :key="stageName" class="flex min-w-0 items-start gap-3 sm:block sm:text-center">
                <span class="relative z-10 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-black transition" :class="stageName === 'final_decision' ? (registration.current_stage === 'final_decision' ? 'bg-brand-700 text-white' : 'bg-slate-100 text-slate-500 ring-1 ring-slate-200') : markerClass(stageMap[stageName])">
                  <svg v-if="isStagePassed(stageName)" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="m5 12 4 4L19 6" /></svg>
                  <span v-else>{{ index + 1 }}</span>
                </span>
                <div class="min-w-0 sm:mt-2">
                  <p class="text-sm font-black text-slate-900">{{ labels[stageName] }}</p>
                  <p class="mt-1 text-xs font-semibold" :class="stageName === registration.current_stage ? 'text-brand-700' : isStagePassed(stageName) ? 'text-emerald-700' : 'text-slate-400'">{{ stageStatusLabel(stageName) }}</p>
                </div>
              </div>
            </div>
          </div>
        </section>

        <div class="grid min-w-0 items-start gap-6 lg:grid-cols-[minmax(0,1.45fr)_minmax(290px,.55fr)]">
          <section class="min-w-0 space-y-5">
            <article v-if="registration.status === 'rejected'" class="overflow-hidden rounded-[2rem] border border-red-200 bg-white shadow-sm">
              <div class="border-b border-red-100 bg-red-50 p-6 sm:p-7"><span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-red-100 text-red-700"><svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.5m0 3.5h.01M10.3 4.2 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3L13.7 4.2a2 2 0 0 0-3.4 0Z" /></svg></span><h2 class="mt-4 text-2xl font-black text-red-950">Pendaftaran belum dapat diterima</h2><p class="mt-2 text-sm leading-6 text-red-900">{{ registration.rejection_reason }}</p></div>
            </article>

            <article v-else class="brand-card rounded-3xl p-6 sm:p-7">
              <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                  <p class="text-xs font-black uppercase tracking-[0.16em] text-brand-700">Tahap {{ activeStageIndex + 1 }} dari 4</p>
                  <h2 class="mt-1 text-2xl font-black text-slate-950">{{ labels[registration.current_stage] }}</h2>
                </div>
                <span class="w-fit rounded-full bg-brand-50 px-3 py-1.5 text-xs font-black text-brand-800 ring-1 ring-brand-200">{{ stageStatusLabel(registration.current_stage) }}</span>
              </div>

              <div class="mt-5 border-t border-slate-100 pt-5">
                <template v-if="registration.current_stage === 'documents'">
                  <p class="text-sm leading-7 text-slate-600"><strong class="text-slate-900">Berkas Anda sedang diperiksa.</strong> Tidak perlu mengirim ulang dokumen kecuali Super Admin memberikan catatan perbaikan.</p>

                  <div class="mt-5 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex min-w-0 items-center gap-3"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-brand-700 shadow-sm"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 3h7l4 4v14H7V3Zm7 0v5h5M10 13h5m-5 4h5" /></svg></span><div class="min-w-0"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">Berkas terkirim</p><p class="mt-0.5 truncate text-sm font-black text-slate-900">{{ registration.dokumen_original_name || 'Paket berkas pendaftaran' }}</p></div></div>
                    <span class="w-fit rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-black text-emerald-700 ring-1 ring-emerald-200">Berhasil diterima</span>
                  </div>

                  <details class="group mt-5 overflow-hidden rounded-2xl border border-brand-200 bg-brand-50/40" :open="stageMap.documents?.status === 'revision_required'">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 text-sm font-black text-brand-950 marker:content-none">
                      <span class="flex items-center gap-3"><span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white text-brand-700 shadow-sm"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 4h14v16H5V4Zm3 4h8m-8 4h8m-8 4h5" /></svg></span>Lihat panduan dan daftar berkas</span>
                      <svg class="h-5 w-5 shrink-0 transition group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9 6 6 6-6" /></svg>
                    </summary>
                    <RegistrationDocumentRequirements class="mx-4 mb-4 border-0 bg-white" :requirements="documentRequirements" compact />
                  </details>

                  <div v-if="stageMap.documents?.status === 'revision_required'" class="mt-5 rounded-2xl border border-amber-300 bg-amber-50 p-5 sm:p-6">
                    <div class="flex gap-3"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-800"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.3 4.2 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3L13.7 4.2a2 2 0 0 0-3.4 0Z" /></svg></span><div><p class="text-xs font-black uppercase tracking-[0.16em] text-amber-700">Tindakan diperlukan</p><h3 class="mt-1 text-lg font-black text-amber-950">Perbaikan paket berkas pendaftaran</h3></div></div>
                    <div class="mt-4 rounded-xl bg-white p-4 ring-1 ring-amber-200"><p class="text-xs font-black uppercase tracking-wide text-amber-700">Catatan dari Super Admin</p><p class="mt-2 whitespace-pre-wrap text-sm font-semibold leading-6 text-amber-950">{{ stageMap.documents.public_notes }}</p></div>
                    <form class="mt-5" @submit.prevent="submitRevision">
                      <label for="revision-document" class="block text-sm font-black text-slate-900">Unggah berkas perbaikan <span class="text-red-600">(Wajib)</span></label>
                      <p class="mt-1 text-sm leading-6 text-slate-600">Unggah kembali seluruh paket berkas. Format PDF, Word, atau Excel dengan ukuran maksimal 10 MB.</p>
                      <input id="revision-document" ref="file" required type="file" accept=".pdf,.doc,.docx,.xls,.xlsx" class="mt-3 block w-full rounded-xl border border-amber-200 bg-white text-sm" @change="selectRevisionFile" />
                      <p v-if="revisionFileName" class="mt-3 rounded-xl bg-white p-3 text-sm text-amber-950 ring-1 ring-amber-200"><strong>Berkas baru:</strong> {{ revisionFileName }}</p>
                      <InputError :message="revision.errors.dokumen" />
                      <button :disabled="revision.processing" class="mt-4 w-full rounded-xl bg-amber-700 px-5 py-3 text-sm font-black text-white shadow-md shadow-amber-200 transition hover:bg-amber-800 disabled:opacity-50 sm:w-auto">{{ revision.processing ? 'Mengirim...' : 'Kirim berkas perbaikan' }}</button>
                    </form>
                  </div>
                </template>

                <template v-else-if="registration.current_stage === 'interview'">
                  <p class="text-sm leading-7 text-slate-600">{{ stageMap.interview?.status === 'scheduled' ? 'Jadwal wawancara Anda sudah tersedia. Persiapkan profil usaha, perkembangan produk, dan rencana bisnis yang akan dijalankan.' : 'Super Admin sedang menyiapkan jadwal wawancara. Informasi waktu dan lokasi akan tampil di halaman ini.' }}</p>
                  <MeetingScheduleCard v-if="stageMap.interview?.status === 'scheduled'" class="mt-5" :scheduled-at="stageMap.interview.scheduled_at" :location="stageMap.interview.location" :notes="stageMap.interview.public_notes" time-label="Waktu wawancara" location-label="Lokasi atau tautan" link-label="Gabung wawancara" />
                </template>

                <template v-else-if="registration.current_stage === 'field_validation'">
                  <p class="text-sm leading-7 text-slate-600">{{ stageMap.field_validation?.status === 'scheduled' ? 'Kunjungan validasi usaha sudah dijadwalkan. Pastikan lokasi usaha dapat dikunjungi dan data usaha yang diperlukan telah tersedia.' : 'Super Admin sedang menyiapkan jadwal kunjungan langsung ke lokasi usaha Anda.' }}</p>
                  <MeetingScheduleCard v-if="stageMap.field_validation?.status === 'scheduled'" class="mt-5" :scheduled-at="stageMap.field_validation.scheduled_at" :location="stageMap.field_validation.location" :notes="stageMap.field_validation.public_notes" time-label="Waktu kunjungan" location-label="Alamat atau peta lokasi" link-label="Buka peta lokasi" />
                </template>

                <template v-else>
                  <div class="rounded-2xl bg-emerald-50 p-5 ring-1 ring-emerald-100"><p class="text-base font-black text-emerald-950">Semua tahap seleksi telah selesai</p><p class="mt-2 text-sm leading-7 text-emerald-900">Super Admin sedang menyiapkan penetapan dan persetujuan akhir. Keputusan akan muncul pada halaman ini setelah proses administrasi selesai.</p></div>
                </template>
              </div>
            </article>
          </section>

          <aside class="min-w-0 space-y-5 lg:sticky lg:top-6">
            <details class="group brand-card rounded-[2rem] p-5 sm:p-6">
              <summary class="flex cursor-pointer list-none items-center justify-between gap-4 marker:content-none">
                <div><p class="text-xs font-black uppercase tracking-[0.16em] text-brand-700">Pembaruan</p><h2 class="mt-1 text-lg font-black text-slate-950">Aktivitas terbaru</h2></div>
                <div class="flex shrink-0 items-center gap-2">
                  <span class="rounded-full bg-brand-50 px-3 py-1.5 text-xs font-black text-brand-700">{{ registration.histories?.length || 0 }} aktivitas</span>
                  <span class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-black text-slate-600 group-open:hidden">Buka</span>
                  <span class="hidden rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-black text-slate-600 group-open:inline">Tutup</span>
                </div>
              </summary>
              <div v-if="registration.histories?.length" class="mt-5 space-y-0 border-t border-slate-100 pt-5">
                <div v-for="(history, index) in registration.histories" :key="history.id" class="relative flex gap-3 pb-5 last:pb-0">
                  <div v-if="index < registration.histories.length - 1" class="absolute left-[7px] top-4 h-full w-px bg-brand-100" />
                  <span class="relative z-10 mt-1.5 h-4 w-4 shrink-0 rounded-full border-4 border-white bg-brand-600 ring-1 ring-brand-200" />
                  <div><p class="text-sm font-bold leading-6 text-slate-800">{{ history.description }}</p><p class="mt-1 text-xs font-medium text-slate-400">{{ formatHistoryDate(history.created_at) }}</p></div>
                </div>
              </div>
              <div v-else class="mt-5 rounded-2xl bg-slate-50 p-5 text-center"><p class="text-sm font-bold text-slate-700">Belum ada pembaruan</p><p class="mt-1 text-xs leading-5 text-slate-500">Aktivitas seleksi akan tampil di sini.</p></div>
            </details>

            <div class="rounded-2xl border border-sky-100 bg-sky-50 p-5"><p class="text-sm font-black text-sky-950">Butuh bantuan?</p><p class="mt-1 text-sm leading-6 text-sky-800">Hubungi pengelola program jika data usaha atau dokumen yang tampil tidak sesuai.</p></div>
          </aside>
        </div>
      </div>
    </main>
  </AuthenticatedLayout>
</template>
