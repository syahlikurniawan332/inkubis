<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import InputError from '@/Components/InputError.vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { computed } from 'vue'

const props = defineProps({ registration: Object })
const order = ['documents', 'interview', 'field_validation']
const labels = { documents: 'Kelengkapan berkas', interview: 'Wawancara', field_validation: 'Validasi lapangan', final_decision: 'Penetapan tenant' }
const stageMap = computed(() => Object.fromEntries((props.registration.stages || []).map(stage => [stage.stage, stage])))

const documentForm = useForm({ status: 'passed', public_notes: '', internal_notes: '' })
const interviewSchedule = useForm({ scheduled_at: '', location: '', public_notes: '' })
const interviewDecision = useForm({ status: 'passed', public_notes: '', internal_notes: '' })
const fieldSchedule = useForm({ scheduled_at: '', location: '', public_notes: '' })
const fieldDecision = useForm({ status: 'passed', public_notes: '', internal_notes: '' })
const finalForm = useForm({ status: 'accepted', rejection_reason: '' })

const patch = (form, routeName) => form.patch(route(routeName, props.registration.id), { preserveScroll: true })
const stateClass = (stage) => ({
  passed: 'bg-emerald-600 text-white ring-emerald-600',
  failed: 'bg-red-600 text-white ring-red-600',
  revision_required: 'bg-amber-500 text-white ring-amber-500',
  scheduled: 'bg-blue-600 text-white ring-blue-600',
  in_progress: 'bg-blue-600 text-white ring-blue-600',
}[stage?.status] || 'bg-white text-slate-400 ring-slate-300')
</script>

<template>
  <Head :title="`Seleksi ${registration.nama_tenant}`" />
  <AuthenticatedLayout>
    <main class="min-h-screen bg-slate-50 px-4 py-7 sm:px-8"><div class="mx-auto max-w-6xl space-y-6">
      <div><Link :href="route('admin.dashboard')" class="text-sm font-bold text-emerald-700">← Kembali ke pipeline</Link></div>
      <section class="rounded-3xl bg-gradient-to-br from-emerald-900 to-teal-700 p-6 text-white shadow-xl sm:p-8">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between"><div><p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-200">{{ registration.inkubis?.nama_program }}</p><h1 class="mt-2 text-2xl font-black sm:text-3xl">{{ registration.nama_tenant }}</h1><p class="mt-2 text-sm text-emerald-100">{{ registration.user?.name }} · {{ registration.user?.email }}</p></div><a :href="route('registration.file', registration.id)" :title="registration.dokumen_original_name" class="max-w-xs truncate rounded-xl bg-white px-4 py-2.5 text-center text-sm font-bold text-emerald-900">Unduh: {{ registration.dokumen_original_name || 'berkas pendaftaran' }}</a></div>
      </section>

      <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        <div class="grid gap-0 sm:grid-cols-4">
          <div v-for="(stageName, index) in [...order, 'final_decision']" :key="stageName" class="relative flex gap-3 pb-6 sm:block sm:pb-0 sm:text-center">
            <div v-if="index" class="absolute left-[17px] top-[-24px] h-6 w-0.5 bg-slate-200 sm:left-auto sm:right-1/2 sm:top-[17px] sm:h-0.5 sm:w-full" />
            <span class="relative z-10 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-black ring-2 ring-inset sm:mx-auto" :class="stageName === 'final_decision' ? (registration.current_stage === 'final_decision' ? 'bg-blue-600 text-white ring-blue-600' : registration.status === 'accepted' ? 'bg-emerald-600 text-white ring-emerald-600' : 'bg-white text-slate-400 ring-slate-300') : stateClass(stageMap[stageName])">{{ stageMap[stageName]?.status === 'passed' || (stageName === 'final_decision' && registration.status === 'accepted') ? '✓' : index + 1 }}</span>
            <div class="sm:mt-3"><p class="text-sm font-black text-slate-800">{{ labels[stageName] }}</p><p class="mt-1 text-xs text-slate-500">{{ stageName === 'final_decision' ? registration.status : stageMap[stageName]?.status }}</p></div>
          </div>
        </div>
      </section>

      <div class="grid gap-6 lg:grid-cols-[minmax(0,1.45fr)_minmax(280px,.75fr)]">
        <section class="space-y-5">
          <article v-if="registration.current_stage === 'documents' && registration.status === 'in_review'" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-black text-slate-900">Pemeriksaan kelengkapan berkas</h2><p class="mt-2 text-sm text-slate-500">Tentukan apakah berkas lengkap, perlu diperbaiki, atau tidak memenuhi syarat.</p>
            <form class="mt-5 space-y-4" @submit.prevent="patch(documentForm, 'admin.registrations.documents.review')"><select v-model="documentForm.status" class="w-full rounded-xl border-slate-200"><option value="passed">Berkas lengkap — lanjut wawancara</option><option value="revision_required">Minta perbaikan berkas</option><option value="failed">Tidak memenuhi syarat</option></select><div><label class="text-sm font-bold text-slate-700">Catatan untuk pendaftar</label><textarea v-model="documentForm.public_notes" rows="4" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="documentForm.errors.public_notes" /></div><div><label class="text-sm font-bold text-slate-700">Catatan internal</label><textarea v-model="documentForm.internal_notes" rows="3" class="mt-2 w-full rounded-xl border-slate-200" /></div><button :disabled="documentForm.processing" class="rounded-xl bg-emerald-700 px-5 py-3 text-sm font-black text-white">Simpan pemeriksaan</button></form>
          </article>

          <article v-if="registration.current_stage === 'interview' && registration.status === 'in_review'" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-black text-slate-900">Tahap wawancara</h2>
            <form v-if="stageMap.interview?.status === 'pending'" class="mt-5 space-y-4" @submit.prevent="patch(interviewSchedule, 'admin.registrations.interview.schedule')"><div class="grid gap-4 sm:grid-cols-2"><div><label class="text-sm font-bold">Tanggal dan waktu</label><input v-model="interviewSchedule.scheduled_at" required type="datetime-local" class="mt-2 w-full rounded-xl border-slate-200" /></div><div><label class="text-sm font-bold">Lokasi/tautan</label><input v-model="interviewSchedule.location" required class="mt-2 w-full rounded-xl border-slate-200" /></div></div><textarea v-model="interviewSchedule.public_notes" rows="3" placeholder="Instruksi untuk pendaftar" class="w-full rounded-xl border-slate-200" /><button :disabled="interviewSchedule.processing" class="rounded-xl bg-blue-700 px-5 py-3 text-sm font-black text-white">Simpan jadwal</button></form>
            <form v-else class="mt-5 space-y-4" @submit.prevent="patch(interviewDecision, 'admin.registrations.interview.decision')"><div class="rounded-2xl bg-blue-50 p-4 text-sm text-blue-900"><strong>{{ stageMap.interview?.scheduled_at }}</strong><br>{{ stageMap.interview?.location }}</div><select v-model="interviewDecision.status" class="w-full rounded-xl border-slate-200"><option value="passed">Lulus wawancara</option><option value="failed">Tidak lulus</option></select><textarea v-model="interviewDecision.public_notes" required rows="4" placeholder="Ringkasan hasil untuk pendaftar" class="w-full rounded-xl border-slate-200" /><InputError :message="interviewDecision.errors.public_notes" /><textarea v-model="interviewDecision.internal_notes" rows="3" placeholder="Catatan internal" class="w-full rounded-xl border-slate-200" /><button :disabled="interviewDecision.processing" class="rounded-xl bg-emerald-700 px-5 py-3 text-sm font-black text-white">Simpan hasil wawancara</button></form>
          </article>

          <article v-if="registration.current_stage === 'field_validation' && registration.status === 'in_review'" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-black text-slate-900">Validasi usaha di lapangan</h2>
            <form v-if="stageMap.field_validation?.status === 'pending'" class="mt-5 space-y-4" @submit.prevent="patch(fieldSchedule, 'admin.registrations.field.schedule')"><div class="grid gap-4 sm:grid-cols-2"><div><label class="text-sm font-bold">Tanggal dan waktu</label><input v-model="fieldSchedule.scheduled_at" required type="datetime-local" class="mt-2 w-full rounded-xl border-slate-200" /></div><div><label class="text-sm font-bold">Alamat kunjungan</label><input v-model="fieldSchedule.location" required class="mt-2 w-full rounded-xl border-slate-200" /></div></div><textarea v-model="fieldSchedule.public_notes" rows="3" placeholder="Persiapan yang harus dilakukan pendaftar" class="w-full rounded-xl border-slate-200" /><button :disabled="fieldSchedule.processing" class="rounded-xl bg-blue-700 px-5 py-3 text-sm font-black text-white">Simpan jadwal kunjungan</button></form>
            <form v-else class="mt-5 space-y-4" @submit.prevent="patch(fieldDecision, 'admin.registrations.field.decision')"><div class="rounded-2xl bg-blue-50 p-4 text-sm text-blue-900"><strong>{{ stageMap.field_validation?.scheduled_at }}</strong><br>{{ stageMap.field_validation?.location }}</div><select v-model="fieldDecision.status" class="w-full rounded-xl border-slate-200"><option value="passed">Usaha tervalidasi</option><option value="failed">Tidak memenuhi syarat</option></select><textarea v-model="fieldDecision.public_notes" required rows="4" placeholder="Hasil validasi untuk pendaftar" class="w-full rounded-xl border-slate-200" /><textarea v-model="fieldDecision.internal_notes" rows="3" placeholder="Catatan internal" class="w-full rounded-xl border-slate-200" /><button :disabled="fieldDecision.processing" class="rounded-xl bg-emerald-700 px-5 py-3 text-sm font-black text-white">Simpan hasil validasi</button></form>
          </article>

          <article v-if="registration.current_stage === 'final_decision' && registration.status === 'awaiting_final'" class="rounded-3xl border border-emerald-200 bg-white p-6 shadow-sm"><h2 class="text-lg font-black text-slate-900">Penetapan tenant</h2><p class="mt-2 text-sm leading-6 text-slate-600">Ketiga tahap telah lulus. Pastikan persetujuan atau MoU telah selesai sebelum mengaktifkan akun tenant.</p><form class="mt-5 space-y-4" @submit.prevent="patch(finalForm, 'admin.registrations.finalize')"><select v-model="finalForm.status" class="w-full rounded-xl border-slate-200"><option value="accepted">Tetapkan sebagai tenant</option><option value="rejected">Tolak pada keputusan akhir</option></select><textarea v-if="finalForm.status === 'rejected'" v-model="finalForm.rejection_reason" required rows="4" placeholder="Alasan penolakan" class="w-full rounded-xl border-slate-200" /><InputError :message="finalForm.errors.decision || finalForm.errors.rejection_reason" /><button :disabled="finalForm.processing" class="rounded-xl bg-emerald-700 px-5 py-3 text-sm font-black text-white">Simpan keputusan akhir</button></form></article>

          <article v-if="['accepted', 'rejected'].includes(registration.status)" class="rounded-3xl border p-6 shadow-sm" :class="registration.status === 'accepted' ? 'border-emerald-200 bg-emerald-50' : 'border-red-200 bg-red-50'"><h2 class="text-lg font-black">{{ registration.status === 'accepted' ? 'Peserta telah menjadi tenant' : 'Pendaftaran ditolak' }}</h2><p v-if="registration.rejection_reason" class="mt-2 text-sm">{{ registration.rejection_reason }}</p></article>
        </section>

        <aside class="space-y-5">
          <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm"><h2 class="font-black text-slate-900">Profil usaha</h2><dl class="mt-4 space-y-4 text-sm"><div><dt class="text-slate-400">Jenis produk</dt><dd class="mt-1 font-bold text-slate-700">{{ registration.jenis_produk }}</dd></div><div><dt class="text-slate-400">Kontak</dt><dd class="mt-1 font-bold text-slate-700">{{ registration.email }}<br>{{ registration.no_hp }}</dd></div><div><dt class="text-slate-400">Deskripsi</dt><dd class="mt-1 leading-6 text-slate-600">{{ registration.deskripsi }}</dd></div></dl></article>
          <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm"><h2 class="font-black text-slate-900">Riwayat</h2><div class="mt-4 space-y-4"><div v-for="history in registration.histories" :key="history.id" class="border-l-2 border-emerald-200 pl-4"><p class="text-sm font-bold text-slate-800">{{ history.description }}</p><p class="mt-1 text-xs text-slate-400">{{ history.actor?.name }} · {{ history.created_at }}</p></div></div></article>
        </aside>
      </div>
    </div></main>
  </AuthenticatedLayout>
</template>
