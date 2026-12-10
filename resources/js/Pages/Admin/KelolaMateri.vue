<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import LearningMaterialsTab from '@/Pages/Admin/Learning/LearningMaterialsTab.vue';
import QuestionBanksTab from '@/Pages/Admin/Learning/QuestionBanksTab.vue';
import AssessmentSettingsTab from '@/Pages/Admin/Learning/AssessmentSettingsTab.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    activeTab: { type: String, default: 'materials' },
    stages: { type: Array, default: () => [] },
    questionBanks: { type: Array, default: () => [] },
    assessmentSettings: { type: Object, default: () => ({}) },
});

const tabs = [
    { key: 'materials', label: 'Materi & Video', route: 'admin.learning.index', description: 'Susun materi dan video.' },
    { key: 'question-banks', label: 'Bank Soal', route: 'admin.learning.question-banks.index', description: 'Kelola soal per materi.' },
    { key: 'assessment-settings', label: 'Pengaturan Tes', route: 'admin.learning.assessments.index', description: 'Atur tes setiap materi.' },
];
</script>

<template>
    <Head title="Pembelajaran Inkubasi" />
    <AuthenticatedLayout>
        <main class="brand-page px-4 py-8 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-6xl space-y-6">
                <header class="brand-hero rounded-[2rem] p-6 sm:p-8">
                    <p class="brand-kicker text-xs">Pembinaan tenant</p>
                    <h1 class="mt-2 text-3xl font-black text-white">Pembelajaran Inkubasi</h1>
                    <p class="mt-2 max-w-3xl text-sm leading-6 text-brand-100 sm:text-base">Kelola materi, bank soal, serta aturan pre-test dan post-test Klasikal 1–3 dalam satu tempat.</p>
                </header>

                <nav class="grid gap-2 rounded-2xl border border-slate-200 bg-white p-2 shadow-sm sm:grid-cols-3" aria-label="Menu pembelajaran inkubasi">
                    <Link v-for="tab in tabs" :key="tab.key" :href="route(tab.route)" class="rounded-xl px-4 py-3 transition" :class="activeTab === tab.key ? 'bg-emerald-600 text-white shadow-md' : 'text-slate-600 hover:bg-slate-50'">
                        <span class="block text-sm font-black">{{ tab.label }}</span>
                        <span class="mt-0.5 hidden text-xs sm:block" :class="activeTab === tab.key ? 'text-emerald-50' : 'text-slate-400'">{{ tab.description }}</span>
                    </Link>
                </nav>

                <LearningMaterialsTab v-if="activeTab === 'materials'" :stages="stages" />
                <QuestionBanksTab v-else-if="activeTab === 'question-banks'" :stages="stages" :question-banks="questionBanks" />
                <AssessmentSettingsTab v-else :stages="stages" :question-banks="questionBanks" :assessment-settings="assessmentSettings" />
            </div>
        </main>
    </AuthenticatedLayout>
</template>
