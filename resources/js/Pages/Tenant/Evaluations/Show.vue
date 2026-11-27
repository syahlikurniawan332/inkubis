<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import FormalEvaluationForm from '@/Components/FormalEvaluationForm.vue'
import { Head, Link } from '@inertiajs/vue3'

defineProps({ evaluation: Object })
const statusLabel = { draft: 'Draf', submitted: 'Menunggu pemeriksaan', revision: 'Perlu perbaikan', finalized: 'Final' }
const statusClass = { draft: 'bg-slate-100 text-slate-700', submitted: 'bg-amber-100 text-amber-800', revision: 'bg-rose-100 text-rose-800', finalized: 'bg-emerald-100 text-emerald-800' }
</script>

<template>
  <Head :title="evaluation.template.short_title" />
  <AuthenticatedLayout>
    <main class="brand-page px-4 py-7 sm:px-8">
      <div class="mx-auto max-w-7xl space-y-6">
        <div><Link :href="route('tenant.evaluations.index')" class="text-sm font-black text-emerald-700">← Kembali ke Evaluasi Usaha</Link></div>
        <section class="brand-hero rounded-[2rem] p-6 sm:p-8"><div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between"><div><p class="brand-kicker text-xs">{{ evaluation.phase }}</p><h1 class="mt-2 text-2xl font-black sm:text-3xl">{{ evaluation.template.title }}</h1><p class="mt-3 text-sm text-brand-100">{{ evaluation.tenant.name }} · {{ evaluation.program.name }}</p><p class="mt-2 text-xs font-bold text-brand-200">Periode {{ evaluation.evaluation_start }} – {{ evaluation.evaluation_end || 'berjalan' }}</p></div><span class="w-fit rounded-full px-3 py-1.5 text-xs font-black" :class="statusClass[evaluation.status]">{{ statusLabel[evaluation.status] }}</span></div></section>

        <FormalEvaluationForm :evaluation="evaluation" :save-route="route('tenant.evaluations.update', evaluation.id)" :submit-route="route('tenant.evaluations.submit', evaluation.id)" />
      </div>
    </main>
  </AuthenticatedLayout>
</template>
