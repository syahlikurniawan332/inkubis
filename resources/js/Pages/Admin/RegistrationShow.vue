<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import InputError from '@/Components/InputError.vue'
import MeetingScheduleCard from '@/Components/MeetingScheduleCard.vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { computed } from 'vue'

const props = defineProps({ registration: Object })
const order = ['documents', 'interview', 'field_validation']
const labels = { documents: 'Kelengkapan berkas', interview: 'Wawancara', field_validation: 'Validasi lapangan', final_decision: 'Penetapan tenant' }
const stageMap = computed(() => Object.fromEntries((props.registration.stages || []).map(stage => [stage.stage, stage])))

const documentForm = useForm({ status: 'passed', public_notes: '' })
const interviewSchedule = useForm({ scheduled_at: '', location: '', public_notes: '' })
const interviewDecision = useForm({ status: 'passed', public_notes: '' })
const fieldSchedule = useForm({ scheduled_at: '', location: '', public_notes: '' })
const fieldDecision = useForm({ status: 'passed', public_notes: '' })
const finalForm = useForm({ status: 'accepted', rejection_reason: '' })

const patch = (form, routeName) => form.patch(route(routeName, props.registration.id), { preserveScroll: true })
const stateClass = (stage) => ({
  passed: 'bg-emerald-600 text-white ring-emerald-600',
  failed: 'bg-red-600 text-white ring-red-600',
  revision_required: 'bg-amber-500 text-white ring-amber-500',
  scheduled: 'bg-blue-600 text-white ring-blue-600',
  in_progress: 'bg-blue-600 text-white ring-blue-600',
}[stage?.status] || 'bg-white text-slate-400 ring-slate-300')
const stageStatusLabel = (stageName) => {
  if (stageName === 'final_decision') {
    return registrationStatusLabel[props.registration.status] || 'Belum dimulai'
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
const registrationStatusLabel = {
  in_review: 'Belum dimulai',
  awaiting_final: 'Menunggu keputusan',
  accepted: 'Diterima',
  rejected: 'Ditolak',
}
const formatHistoryDate = (value) => {
  if (!value) return ''
  const date = new Date(String(value).replace(/\.(\d{3})\d*Z$/, '.$1Z'))
  if (Number.isNaN(date.getTime())) return value
  return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Jakarta' }).format(date)
}
</script>

<template>
  <Head :title="`Seleksi ${registration.nama_tenant}`" />
  <AuthenticatedLayout>
    <main class="brand-page px-4 py-7 sm:px-8"><div class="mx-auto max-w-6xl space-y-6">
      <div><Link :href="route('admin.dashboard')" class="text-sm font-bold text-brand-700">← Kembali ke pipeline</Link></div>
      <section class="brand-hero rounded-3xl p-6 sm:p-8">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between"><div><p class="brand-kicker text-xs">{{ registration.inkubis?.nama_program }}</p><h1 class="mt-2 text-2xl font-black sm:text-3xl">{{ registration.nama_tenant }}</h1><p class="mt-2 text-sm text-brand-100">{{ registration.user?.name }} · {{ registration.user?.email }}</p></div><a :href="route('registration.file', registration.id)" :title="registration.dokumen_original_name" class="max-w-xs truncate rounded-xl bg-white px-4 py-2.5 text-center text-sm font-bold text-brand-950">Unduh: {{ registration.dokumen_original_name || 'berkas pendaftaran' }}</a></div>
      </section>

      <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        <div class="grid gap-0 sm:grid-cols-4">
          <div v-for="(stageName, index) in [...order, 'final_decision']" :key="stageName" class="relative flex gap-3 pb-6 sm:block sm:pb-0 sm:text-center">
            <div v-if="index" class="absolute left-[17px] top-[-24px] h-6 w-0.5 bg-slate-200 sm:left-auto sm:right-1/2 sm:top-[17px] sm:h-0.5 sm:w-full" />
            <span class="relative z-10 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-black ring-2 ring-inset sm:mx-auto" :class="stageName === 'final_decision' ? (registration.current_stage === 'final_decision' ? 'bg-blue-600 text-white ring-blue-600' : registration.status === 'accepted' ? 'bg-emerald-600 text-white ring-emerald-600' : 'bg-white text-slate-400 ring-slate-300') : stateClass(stageMap[stageName])">{{ stageMap[stageName]?.status === 'passed' || (stageName === 'final_decision' && registration.status === 'accepted') ? '✓' : index + 1 }}</span>
            <div class="sm:mt-3"><p class="text-sm font-black text-slate-800">{{ labels[stageName] }}</p><p class="mt-1 text-xs font-semibold text-slate-500">{{ stageStatusLabel(stageName) }}</p></div>
          </div>
        </div>
      </section>

      <div class="grid gap-6 lg:grid-cols-[minmax(0,1.45fr)_minmax(280px,.75fr)]">
        <section class="space-y-5">
          <article v-if="registration.current_stage === 'documents' && registration.status === 'in_review'" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-black text-slate-900">Pemeriksaan kelengkapan berkas</h2><p class="mt-2 text-sm text-slate-500">Tentukan apakah berkas lengkap, perlu diperbaiki, atau tidak memenuhi syarat.</p>
            <form class="mt-5 space-y-4" @submit.prevent="patch(documentForm, 'admin.registrations.documents.review')"><select v-model="documentForm.status" class="w-full rounded-xl border-slate-200"><option value="passed">Berkas lengkap — lanjut wawancara</option><option value="revision_required">Minta perbaikan berkas</option><option value="failed">Tidak memenuhi syarat</option></select><div v-if="documentForm.status !== 'passed'" class="rounded-2xl border p-4" :class="documentForm.status === 'revision_required' ? 'border-amber-200 bg-amber-50' : 'border-red-200 bg-red-50'"><label for="document-public-notes" class="text-sm font-bold text-slate-800">{{ documentForm.status === 'revision_required' ? 'Catatan perbaikan untuk pendaftar' : 'Alasan penolakan untuk pendaftar' }}</label><p class="mt-1 text-xs leading-5 text-slate-600">{{ documentForm.status === 'revision_required' ? 'Jelaskan dokumen atau informasi yang harus diperbaiki.' : 'Jelaskan alasan berkas belum memenuhi persyaratan.' }}</p><textarea id="document-public-notes" v-model="documentForm.public_notes" required rows="4" class="mt-3 w-full rounded-xl border-slate-200 bg-white" /><InputError :message="documentForm.errors.public_notes" /></div><button :disabled="documentForm.processing" class="rounded-xl bg-emerald-700 px-5 py-3 text-sm font-black text-white">Simpan pemeriksaan</button></form>
          </article>

          <article v-if="registration.current_stage === 'interview' && registration.status === 'in_review'" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
            <template v-if="stageMap.interview?.status === 'pending'">
              <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div><p class="text-xs font-black uppercase tracking-[0.16em] text-brand-700">Tahap 2 dari 4</p><h2 class="mt-1 text-xl font-black text-slate-900">Jadwalkan wawancara</h2><p class="mt-2 text-sm leading-6 text-slate-500">Tentukan waktu dan tempat pertemuan dengan calon tenant.</p></div>
                <span class="inline-flex w-fit rounded-full bg-amber-50 px-3 py-1.5 text-xs font-black text-amber-700 ring-1 ring-amber-200">Belum dijadwalkan</span>
              </div>
              <form class="mt-5" @submit.prevent="patch(interviewSchedule, 'admin.registrations.interview.schedule')">
                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5">
                  <div class="grid gap-4 sm:grid-cols-2">
                    <div><label for="interview-date" class="text-sm font-black text-slate-800">Tanggal dan waktu</label><input id="interview-date" v-model="interviewSchedule.scheduled_at" required type="datetime-local" class="mt-2 w-full rounded-xl border-slate-200 bg-white" /><InputError :message="interviewSchedule.errors.scheduled_at" /></div>
                    <div><label for="interview-location" class="text-sm font-black text-slate-800">Tempat atau tautan</label><input id="interview-location" v-model="interviewSchedule.location" required placeholder="Ruang BDI atau tautan Meet/Zoom" class="mt-2 w-full rounded-xl border-slate-200 bg-white" /><p class="mt-1.5 text-xs leading-5 text-slate-500">Tautan akan dapat diklik langsung oleh pendaftar.</p><InputError :message="interviewSchedule.errors.location" /></div>
                  </div>
                  <div class="mt-4"><label for="interview-notes" class="text-sm font-black text-slate-800">Persiapan peserta <span class="font-semibold text-slate-400">(opsional)</span></label><textarea id="interview-notes" v-model="interviewSchedule.public_notes" rows="2" placeholder="Contoh: Siapkan profil usaha dan bergabung 10 menit lebih awal." class="mt-2 w-full rounded-xl border-slate-200 bg-white" /></div>
                </div>
                <div class="mt-5 flex flex-col gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between"><p class="text-xs leading-5 text-slate-500">Jadwal akan langsung tampil pada halaman pendaftar.</p><button :disabled="interviewSchedule.processing" class="w-full rounded-xl bg-blue-700 px-5 py-3 text-sm font-black text-white transition hover:bg-blue-800 disabled:opacity-50 sm:w-auto">Kirim jadwal wawancara</button></div>
              </form>
            </template>
            <template v-else><div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"><div><p class="text-xs font-black uppercase tracking-[0.16em] text-emerald-700">Tahap 2 dari 4 · Jadwal aktif</p><h2 class="mt-1 text-xl font-black text-slate-900">Wawancara sudah dijadwalkan</h2><p class="mt-1 text-sm text-slate-500">Jadwal berikut sudah tersedia pada halaman pendaftar.</p></div><span class="inline-flex w-fit items-center gap-2 rounded-full bg-emerald-100 px-3 py-1.5 text-xs font-black text-emerald-800"><span>✓</span>Terkirim</span></div><MeetingScheduleCard class="mt-5" :scheduled-at="stageMap.interview?.scheduled_at" :location="stageMap.interview?.location" :notes="stageMap.interview?.public_notes" time-label="Waktu wawancara" location-label="Lokasi atau tautan" link-label="Buka tautan pertemuan" minimal /><details class="group mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-slate-50"><summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 marker:content-none"><span><strong class="block text-sm text-slate-900">Isi hasil wawancara</strong><span class="mt-1 block text-xs text-slate-500">Buka setelah wawancara selesai.</span></span><span class="rounded-lg bg-white px-3 py-2 text-xs font-black text-brand-700 shadow-sm ring-1 ring-slate-200 group-open:hidden">Buka form</span><span class="hidden rounded-lg bg-white px-3 py-2 text-xs font-black text-slate-600 shadow-sm ring-1 ring-slate-200 group-open:inline">Tutup</span></summary><form class="border-t border-slate-200 bg-white p-5" @submit.prevent="patch(interviewDecision, 'admin.registrations.interview.decision')"><div><label for="interview-result" class="text-sm font-black text-slate-800">Keputusan wawancara</label><select id="interview-result" v-model="interviewDecision.status" class="mt-2 w-full rounded-xl border-slate-200 bg-white"><option value="passed">Lulus wawancara</option><option value="failed">Tidak lulus</option></select></div><div class="mt-5"><label for="interview-result-notes" class="text-sm font-black text-slate-800">Ringkasan hasil untuk pendaftar</label><textarea id="interview-result-notes" v-model="interviewDecision.public_notes" required rows="4" placeholder="Tuliskan hasil penilaian secara singkat dan jelas." class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="interviewDecision.errors.public_notes" /></div><button :disabled="interviewDecision.processing" class="mt-5 w-full rounded-xl bg-emerald-700 px-5 py-3 text-sm font-black text-white transition hover:bg-emerald-800 disabled:opacity-50 sm:w-auto">Simpan hasil wawancara</button></form></details></template>
          </article>

          <article v-if="registration.current_stage === 'field_validation' && registration.status === 'in_review'" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
            <template v-if="stageMap.field_validation?.status === 'pending'">
              <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div><p class="text-xs font-black uppercase tracking-[0.16em] text-brand-700">Tahap 3 dari 4</p><h2 class="mt-1 text-xl font-black text-slate-900">Jadwalkan validasi lapangan</h2><p class="mt-2 text-sm leading-6 text-slate-500">Tentukan waktu kunjungan dan lokasi usaha calon tenant.</p></div>
                <span class="inline-flex w-fit rounded-full bg-amber-50 px-3 py-1.5 text-xs font-black text-amber-700 ring-1 ring-amber-200">Belum dijadwalkan</span>
              </div>
              <form class="mt-5" @submit.prevent="patch(fieldSchedule, 'admin.registrations.field.schedule')">
                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5">
                  <div class="grid gap-4 sm:grid-cols-2">
                    <div><label for="field-date" class="text-sm font-black text-slate-800">Tanggal dan waktu</label><input id="field-date" v-model="fieldSchedule.scheduled_at" required type="datetime-local" class="mt-2 w-full rounded-xl border-slate-200 bg-white" /><InputError :message="fieldSchedule.errors.scheduled_at" /></div>
                    <div><label for="field-location" class="text-sm font-black text-slate-800">Alamat atau tautan peta</label><input id="field-location" v-model="fieldSchedule.location" required placeholder="Alamat usaha atau tautan Google Maps" class="mt-2 w-full rounded-xl border-slate-200 bg-white" /><p class="mt-1.5 text-xs leading-5 text-slate-500">Tautan peta akan dapat diklik langsung oleh pendaftar.</p><InputError :message="fieldSchedule.errors.location" /></div>
                  </div>
                  <div class="mt-4"><label for="field-notes" class="text-sm font-black text-slate-800">Persiapan peserta <span class="font-semibold text-slate-400">(opsional)</span></label><textarea id="field-notes" v-model="fieldSchedule.public_notes" rows="2" placeholder="Contoh: Siapkan dokumen legalitas dan tunjukkan proses produksi." class="mt-2 w-full rounded-xl border-slate-200 bg-white" /></div>
                </div>
                <div class="mt-5 flex flex-col gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between"><p class="text-xs leading-5 text-slate-500">Jadwal akan langsung tampil pada halaman pendaftar.</p><button :disabled="fieldSchedule.processing" class="w-full rounded-xl bg-blue-700 px-5 py-3 text-sm font-black text-white transition hover:bg-blue-800 disabled:opacity-50 sm:w-auto">Kirim jadwal kunjungan</button></div>
              </form>
            </template>
            <template v-else><div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"><div><p class="text-xs font-black uppercase tracking-[0.16em] text-emerald-700">Tahap 3 dari 4 · Jadwal aktif</p><h2 class="mt-1 text-xl font-black text-slate-900">Kunjungan sudah dijadwalkan</h2><p class="mt-1 text-sm text-slate-500">Jadwal berikut sudah tersedia pada halaman pendaftar.</p></div><span class="inline-flex w-fit items-center gap-2 rounded-full bg-emerald-100 px-3 py-1.5 text-xs font-black text-emerald-800"><span>✓</span>Terkirim</span></div><MeetingScheduleCard class="mt-5" :scheduled-at="stageMap.field_validation?.scheduled_at" :location="stageMap.field_validation?.location" :notes="stageMap.field_validation?.public_notes" time-label="Waktu kunjungan" location-label="Alamat atau peta lokasi" link-label="Buka peta lokasi" minimal /><details class="group mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-slate-50"><summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 marker:content-none"><span><strong class="block text-sm text-slate-900">Isi hasil validasi lapangan</strong><span class="mt-1 block text-xs text-slate-500">Buka setelah kunjungan selesai.</span></span><span class="rounded-lg bg-white px-3 py-2 text-xs font-black text-brand-700 shadow-sm ring-1 ring-slate-200 group-open:hidden">Buka form</span><span class="hidden rounded-lg bg-white px-3 py-2 text-xs font-black text-slate-600 shadow-sm ring-1 ring-slate-200 group-open:inline">Tutup</span></summary><form class="border-t border-slate-200 bg-white p-5" @submit.prevent="patch(fieldDecision, 'admin.registrations.field.decision')"><div><label for="field-result" class="text-sm font-black text-slate-800">Keputusan validasi</label><select id="field-result" v-model="fieldDecision.status" class="mt-2 w-full rounded-xl border-slate-200 bg-white"><option value="passed">Usaha tervalidasi</option><option value="failed">Tidak memenuhi syarat</option></select></div><div class="mt-5"><label for="field-result-notes" class="text-sm font-black text-slate-800">Ringkasan hasil untuk pendaftar</label><textarea id="field-result-notes" v-model="fieldDecision.public_notes" required rows="4" placeholder="Tuliskan hasil kunjungan secara singkat dan jelas." class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="fieldDecision.errors.public_notes" /></div><button :disabled="fieldDecision.processing" class="mt-5 w-full rounded-xl bg-emerald-700 px-5 py-3 text-sm font-black text-white transition hover:bg-emerald-800 disabled:opacity-50 sm:w-auto">Simpan hasil validasi</button></form></details></template>
          </article>

          <article v-if="registration.current_stage === 'final_decision' && registration.status === 'awaiting_final'" class="rounded-3xl border border-emerald-200 bg-white p-6 shadow-sm"><h2 class="text-lg font-black text-slate-900">Penetapan tenant</h2><p class="mt-2 text-sm leading-6 text-slate-600">Ketiga tahap telah lulus. Pastikan persetujuan atau MoU telah selesai sebelum mengaktifkan akun tenant.</p><form class="mt-5 space-y-4" @submit.prevent="patch(finalForm, 'admin.registrations.finalize')"><select v-model="finalForm.status" class="w-full rounded-xl border-slate-200"><option value="accepted">Tetapkan sebagai tenant</option><option value="rejected">Tolak pada keputusan akhir</option></select><textarea v-if="finalForm.status === 'rejected'" v-model="finalForm.rejection_reason" required rows="4" placeholder="Alasan penolakan" class="w-full rounded-xl border-slate-200" /><InputError :message="finalForm.errors.decision || finalForm.errors.rejection_reason" /><button :disabled="finalForm.processing" class="rounded-xl bg-emerald-700 px-5 py-3 text-sm font-black text-white">Simpan keputusan akhir</button></form></article>

          <article v-if="['accepted', 'rejected'].includes(registration.status)" class="rounded-3xl border p-6 shadow-sm" :class="registration.status === 'accepted' ? 'border-emerald-200 bg-emerald-50' : 'border-red-200 bg-red-50'"><h2 class="text-lg font-black">{{ registration.status === 'accepted' ? 'Peserta telah menjadi tenant' : 'Pendaftaran ditolak' }}</h2><p v-if="registration.rejection_reason" class="mt-2 text-sm">{{ registration.rejection_reason }}</p></article>
        </section>

        <aside class="space-y-5">
          <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm"><h2 class="font-black text-slate-900">Profil usaha</h2><dl class="mt-4 space-y-4 text-sm"><div><dt class="text-slate-400">Jenis produk</dt><dd class="mt-1 font-bold text-slate-700">{{ registration.jenis_produk }}</dd></div><div><dt class="text-slate-400">Kontak</dt><dd class="mt-1 font-bold text-slate-700">{{ registration.email }}<br>{{ registration.no_hp }}</dd></div><div><dt class="text-slate-400">Deskripsi</dt><dd class="mt-1 leading-6 text-slate-600">{{ registration.deskripsi }}</dd></div></dl></article>
          <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm"><h2 class="font-black text-slate-900">Riwayat</h2><div class="mt-4 space-y-4"><div v-for="history in registration.histories" :key="history.id" class="border-l-2 border-emerald-200 pl-4"><p class="text-sm font-bold text-slate-800">{{ history.description }}</p><p class="mt-1 text-xs text-slate-400">{{ history.actor?.name }} · {{ formatHistoryDate(history.created_at) }}</p></div></div></article>
        </aside>
      </div>
    </div></main>
  </AuthenticatedLayout>
</template>
