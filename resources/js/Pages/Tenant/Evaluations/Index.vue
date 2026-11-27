<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { Head, Link } from '@inertiajs/vue3'

defineProps({ tenant: Object, evaluations: Array })
const statusLabel = { draft: 'Perlu diisi', submitted: 'Menunggu pemeriksaan', revision: 'Perlu diperbaiki', finalized: 'Selesai' }
const statusClass = { draft: 'bg-sky-100 text-sky-800', submitted: 'bg-amber-100 text-amber-800', revision: 'bg-rose-100 text-rose-800', finalized: 'bg-emerald-100 text-emerald-800' }
</script>

<template>
  <Head title="Evaluasi Usaha" />
  <AuthenticatedLayout>
    <main class="brand-page px-4 py-7 sm:px-8">
      <div class="mx-auto max-w-6xl space-y-6">
        <section class="brand-hero rounded-[2rem] p-6 sm:p-9"><p class="brand-kicker text-xs">Monitoring dan evaluasi</p><h1 class="mt-2 text-3xl font-black">Evaluasi Usaha</h1><p class="mt-3 max-w-3xl text-sm leading-6 text-brand-100">Lengkapi instrumen yang dibuka Super Admin, unggah bukti pada bagian yang sesuai, lalu ajukan untuk diperiksa.</p><div class="mt-5 inline-flex rounded-xl bg-white/10 px-4 py-3 text-sm font-bold">{{ tenant.name }} · {{ tenant.program }}</div></section>

        <section v-if="evaluations.length" class="grid gap-5 md:grid-cols-2">
          <Link v-for="evaluation in evaluations" :key="evaluation.id" :href="route('tenant.evaluations.show', evaluation.id)" class="brand-card brand-card-interactive group overflow-hidden rounded-3xl">
            <div class="p-6"><div class="flex items-start justify-between gap-3"><div><p class="text-xs font-black uppercase tracking-wide text-brand-700">{{ evaluation.phase }}</p><h2 class="mt-2 text-lg font-black text-slate-900">{{ evaluation.template.short_title }}</h2></div><span class="shrink-0 rounded-full px-3 py-1 text-xs font-black" :class="statusClass[evaluation.status]">{{ statusLabel[evaluation.status] }}</span></div><p class="mt-3 text-sm leading-6 text-slate-500">{{ evaluation.template.description }}</p><div class="mt-5 flex items-center justify-between text-xs font-bold text-slate-500"><span>Kelengkapan data</span><span>{{ evaluation.completion }}%</span></div><div class="mt-2 h-2.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-gradient-to-r from-industry-blue to-brand-500" :style="{ width: `${evaluation.completion}%` }" /></div></div>
            <div class="flex items-center justify-between border-t border-slate-100 bg-slate-50 px-6 py-4 text-sm"><span class="text-slate-500">{{ evaluation.evaluation_start }} – {{ evaluation.evaluation_end || 'berjalan' }}</span><span class="font-black text-emerald-700 group-hover:translate-x-1">Buka evaluasi →</span></div>
          </Link>
        </section>
        <section v-else class="rounded-3xl border border-dashed border-slate-300 bg-white p-12 text-center"><div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-2xl">✓</div><h2 class="mt-4 font-black text-slate-900">Belum ada evaluasi yang dibuka</h2><p class="mt-2 text-sm text-slate-500">Instrumen akan muncul setelah Super Admin membuka periode evaluasi untuk usaha Anda.</p></section>
      </div>
    </main>
  </AuthenticatedLayout>
</template>
