<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    stage: Object,
    canPreviewDrafts: Boolean,
    learningProgress: { type: Object, default: () => ({}) },
    bootcampFlow: {
        type: Object,
        default: () => ({
            enabled: false,
            mode: 'off',
            sequentialLockEnabled: false,
        }),
    },
});
const firstClassical = props.stage.classicals?.[0] ?? null;
const firstMaterial = firstClassical?.materials?.[0] ?? null;
const openClassicalId = ref(firstClassical?.id ?? null);
const selectedMaterialId = ref(firstMaterial?.id ?? null);
const selectedSubmaterialId = ref(firstMaterial?.submaterials?.[0]?.id ?? null);
const activeLessonId = ref(null);
const displayStageName = computed(() => props.stage.slug === 'inkubasi' ? 'Masa Inkubasi' : props.stage.name);
const usesBootcampFlow = computed(() => props.bootcampFlow.enabled && props.stage.slug === 'inkubasi');

function assessmentFor(material) {
    return material?.assessment_setting ?? null;
}

function assessmentIsActive(material) {
    return Boolean(assessmentFor(material)?.is_active);
}

function progressFor(material) {
    return props.learningProgress[material?.id] ?? { unlocked: true, lessons: {} };
}

function lessonState(lesson) {
    return progressFor(selectedMaterial.value).lessons?.[lesson.id] ?? { unlocked: props.canPreviewDrafts, opened: false, completed: false };
}

function submaterialUnlocked(submaterial) {
    return props.canPreviewDrafts || !submaterial.lessons.length || lessonState(submaterial.lessons[0]).unlocked;
}

const selectedMaterial = computed(() => {
    for (const classical of props.stage.classicals ?? []) {
        const material = classical.materials.find(item => item.id === selectedMaterialId.value);
        if (material) return { ...material, classical };
    }
    return null;
});
const selectedSubmaterial = computed(() => selectedMaterial.value?.submaterials.find(item => item.id === selectedSubmaterialId.value) ?? null);

function toggleClassical(classical) {
    openClassicalId.value = openClassicalId.value === classical.id ? null : classical.id;
    activeLessonId.value = null;
}

function toggleMaterial(classical, material) {
    if (!props.canPreviewDrafts && !progressFor(material).unlocked) return;
    openClassicalId.value = classical.id;
    activeLessonId.value = null;
    if (selectedMaterialId.value === material.id) {
        selectedMaterialId.value = null;
        selectedSubmaterialId.value = null;
        return;
    }
    selectedMaterialId.value = material.id;
    selectedSubmaterialId.value = material.submaterials[0]?.id ?? null;
}

function toggleSubmaterial(submaterial) {
    if (!submaterialUnlocked(submaterial)) return;
    selectedSubmaterialId.value = selectedSubmaterialId.value === submaterial.id ? null : submaterial.id;
    activeLessonId.value = null;
}

function drivePreviewUrl(url) {
    const fileId = url?.match(/drive\.google\.com\/file\/d\/([^/]+)/)?.[1];
    return fileId ? `https://drive.google.com/file/d/${fileId}/preview` : '';
}

function toggleVideo(lesson) {
    if (!props.canPreviewDrafts && !lessonState(lesson).unlocked) return;
    if (activeLessonId.value === lesson.id) {
        activeLessonId.value = null;
        return;
    }
    if (props.canPreviewDrafts) {
        activeLessonId.value = lesson.id;
        return;
    }
    router.post(route('learning.lessons.open', lesson.id), {}, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => { activeLessonId.value = lesson.id; },
    });
}

function completeLesson(lesson) {
    router.post(route('learning.lessons.complete', lesson.id), {}, { preserveScroll: true });
}

function classicalVideoCount(classical) {
    return classical.materials.reduce((materialTotal, material) => (
        materialTotal + material.submaterials.reduce((submaterialTotal, submaterial) => (
            submaterialTotal + submaterial.lessons.length
        ), 0)
    ), 0);
}
</script>

<template>
    <Head :title="`Materi ${displayStageName}`" />
    <AuthenticatedLayout>
        <main class="brand-page px-4 py-7 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-5xl space-y-6">
                <nav class="flex items-center gap-2 text-sm text-slate-500" aria-label="Breadcrumb"><Link :href="route('welcome')" class="hover:text-emerald-700">Materi Inkubasi</Link><span>/</span><span class="font-semibold text-slate-700">{{ displayStageName }}</span></nav>

                <header class="brand-hero rounded-[2rem] p-6 sm:p-8">
                    <p class="brand-kicker text-xs">Pembelajaran tenant</p>
                    <h1 class="mt-2 text-3xl font-black text-white sm:text-4xl">{{ displayStageName }}</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-brand-100 sm:text-base">{{ stage.description }}</p>
                    <p v-if="usesBootcampFlow" class="mt-5 inline-flex items-center gap-2 rounded-full bg-white/10 px-3.5 py-2 text-xs font-bold text-white ring-1 ring-white/20">
                        <svg class="h-4 w-4 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" /></svg>
                        Alur berurutan: Pre-test → Materi → Post-test
                    </p>
                    <p v-if="canPreviewDrafts" class="mt-4 inline-flex rounded-full bg-amber-300/20 px-3 py-1.5 text-xs font-bold text-amber-100 ring-1 ring-amber-200/30">Mode pratinjau Super Admin menampilkan materi draf.</p>
                </header>

                <div v-if="!stage.classicals.length" class="rounded-3xl border border-slate-200 bg-white p-10 text-center shadow-sm"><div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">▤</div><h2 class="text-lg font-bold text-slate-800">Materi belum tersedia</h2><p class="mt-1 text-sm text-slate-500">Materi untuk tahap ini masih disiapkan.</p></div>

                <section v-else class="space-y-4" aria-label="Materi bootcamp">
                    <article v-for="classical in stage.classicals" :key="classical.id" class="overflow-hidden rounded-3xl border bg-white shadow-sm" :class="openClassicalId === classical.id ? 'border-emerald-300 ring-1 ring-emerald-100' : 'border-slate-200'">
                        <button type="button" class="flex w-full items-center gap-4 p-5 text-left sm:p-6" @click="toggleClassical(classical)">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl font-black" :class="openClassicalId === classical.id ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700'">{{ classical.sort_order }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-lg font-black text-slate-900">{{ classical.name }}</span>
                                <span v-if="usesBootcampFlow" class="mt-1 block text-sm text-slate-500">Pre-test · {{ classicalVideoCount(classical) }} video · Post-test</span>
                                <span v-else class="mt-1 block text-sm text-slate-500">{{ classical.materials.length }} materi tersedia</span>
                            </span>
                            <svg class="h-5 w-5 text-slate-500 transition" :class="openClassicalId === classical.id ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 9-7 7-7-7" /></svg>
                        </button>

                        <div v-if="openClassicalId === classical.id" class="space-y-3 border-t border-slate-100 bg-slate-50/70 p-4 sm:p-5">
                            <p v-if="!classical.materials.length" class="rounded-2xl border border-dashed border-slate-300 bg-white p-7 text-center text-sm text-slate-500">Materi pada klasikal ini belum tersedia.</p>

                            <article v-for="material in classical.materials" :key="material.id" class="overflow-hidden rounded-2xl border bg-white" :class="selectedMaterialId === material.id ? 'border-emerald-300 shadow-sm' : 'border-slate-200'">
                                <button type="button" :disabled="!canPreviewDrafts && !progressFor(material).unlocked" class="flex w-full items-center gap-3 p-4 text-left disabled:cursor-not-allowed disabled:bg-slate-50 disabled:opacity-60 sm:p-5" @click="toggleMaterial(classical, material)">
                                    <span class="flex h-10 min-w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 px-1 text-xs font-black text-slate-600">{{ classical.sort_order }}.{{ material.sort_order }}</span>
                                    <span class="min-w-0 flex-1"><span class="block font-bold text-slate-900">{{ material.title }}</span><span class="mt-1 block text-xs text-slate-500">{{ material.submaterials.length }} sub-bab</span></span>
                                    <span v-if="usesBootcampFlow" class="rounded-full px-2.5 py-1 text-[10px] font-black" :class="assessmentIsActive(material) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'">Tes {{ assessmentIsActive(material) ? 'aktif' : 'nonaktif' }}</span>
                                    <span v-if="usesBootcampFlow && !canPreviewDrafts && !progressFor(material).unlocked" class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-black text-slate-500">Terkunci</span>
                                    <span v-if="!material.is_published" class="rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-black text-amber-700">Draf materi</span>
                                    <svg class="h-5 w-5 shrink-0 text-slate-400 transition" :class="selectedMaterialId === material.id ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 9-7 7-7-7" /></svg>
                                </button>

                                <div v-if="selectedMaterialId === material.id && selectedMaterial" class="space-y-4 border-t border-slate-100 p-4 sm:p-6">
                                    <Link v-if="usesBootcampFlow && !canPreviewDrafts && assessmentIsActive(selectedMaterial) && progressFor(selectedMaterial).unlocked && !progressFor(selectedMaterial).pre_completed" :href="route('learning.assessments.show', [stage.slug, selectedMaterial.id, 'pre'])" class="flex items-center gap-4 rounded-xl border border-emerald-300 bg-white p-4 text-left transition hover:bg-emerald-50">
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-600 font-black text-white">1</span>
                                        <span class="min-w-0 flex-1"><span class="block text-xs font-black uppercase tracking-[0.14em] text-emerald-700">Uji pengetahuanmu sekarang</span><span class="mt-1 block font-black text-slate-900">Mulai pre-test {{ selectedMaterial.title }}</span><span class="mt-1 block text-xs text-slate-500">{{ assessmentFor(selectedMaterial).pre_question_count }} soal · {{ assessmentFor(selectedMaterial).duration_minutes }} menit</span></span><span class="text-xl text-emerald-600">→</span>
                                    </Link>
                                    <div v-else-if="usesBootcampFlow" class="flex items-center gap-4 rounded-xl border p-4" :class="progressFor(selectedMaterial).pre_completed ? 'border-emerald-200 bg-emerald-50' : 'border-slate-200 bg-slate-100 text-slate-400'">
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl font-black" :class="progressFor(selectedMaterial).pre_completed ? 'bg-emerald-600 text-white' : 'bg-slate-200'">{{ progressFor(selectedMaterial).pre_completed ? '✓' : '1' }}</span>
                                        <span><span class="block text-xs font-black uppercase tracking-[0.14em]">Pre-test</span><span class="mt-1 block font-bold">{{ progressFor(selectedMaterial).pre_completed ? `Selesai · Nilai ${progressFor(selectedMaterial).pre_score}` : 'Belum dapat dimulai' }}</span></span>
                                    </div>
                                    <div v-if="selectedMaterial.description" class="rounded-2xl bg-slate-50 p-4 text-sm leading-7 text-slate-600 sm:p-5">{{ selectedMaterial.description }}</div>
                                    <p v-if="!selectedMaterial.submaterials.length" class="rounded-2xl border border-dashed border-slate-300 p-7 text-center text-sm text-slate-500">Sub-bab belum tersedia.</p>

                                    <article v-for="submaterial in selectedMaterial.submaterials" :key="submaterial.id" class="overflow-hidden rounded-xl border" :class="selectedSubmaterialId === submaterial.id ? 'border-emerald-300' : 'border-slate-200'">
                                        <button type="button" :disabled="!submaterialUnlocked(submaterial)" class="flex w-full items-center gap-3 p-4 text-left disabled:cursor-not-allowed disabled:bg-slate-100 disabled:opacity-60" @click="toggleSubmaterial(submaterial)">
                                            <span class="rounded-lg bg-emerald-50 px-2.5 py-1.5 text-xs font-black text-emerald-700">{{ classical.sort_order }}.{{ material.sort_order }}.{{ submaterial.sort_order }}</span>
                                            <span class="min-w-0 flex-1"><span class="block text-sm font-bold text-slate-800">{{ submaterial.title }}</span><span class="mt-1 block text-xs text-slate-500">{{ submaterial.lessons.length }} video</span></span>
                                            <span v-if="!submaterialUnlocked(submaterial)" class="rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-500">Terkunci</span>
                                            <span v-if="!submaterial.is_published" class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700">Draf</span>
                                            <svg class="h-4 w-4 shrink-0 text-slate-400 transition" :class="selectedSubmaterialId === submaterial.id ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 9-7 7-7-7" /></svg>
                                        </button>

                                        <div v-if="selectedSubmaterialId === submaterial.id && selectedSubmaterial" class="space-y-4 border-t border-slate-100 bg-slate-50/50 p-4 sm:p-5">
                                            <p v-if="selectedSubmaterial.description" class="whitespace-pre-line text-sm leading-7 text-slate-600">{{ selectedSubmaterial.description }}</p>
                                            <p v-if="!selectedSubmaterial.lessons.length" class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-slate-500">Video belum tersedia.</p>

                                            <article v-for="(lesson, lessonIndex) in selectedSubmaterial.lessons" :key="lesson.id" class="overflow-hidden rounded-2xl border bg-white" :class="activeLessonId === lesson.id ? 'border-emerald-400 ring-1 ring-emerald-100' : 'border-slate-200'">
                                                <div class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:p-5">
                                                    <button type="button" :disabled="!lesson.drive_url || (!canPreviewDrafts && !lessonState(lesson).unlocked)" @click="toggleVideo(lesson)" class="flex h-16 w-full shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-slate-100 to-emerald-50 text-emerald-600 disabled:cursor-not-allowed disabled:grayscale sm:w-24"><span class="flex h-11 w-11 items-center justify-center rounded-full bg-white shadow-sm"><svg v-if="activeLessonId !== lesson.id" class="ml-1 h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z" /></svg><svg v-else class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2" d="M6 6l12 12M18 6 6 18" /></svg></span></button>
                                                    <div class="min-w-0 flex-1"><p class="text-xs font-black uppercase tracking-wide text-emerald-600">Video {{ classical.sort_order }}.{{ material.sort_order }}.{{ submaterial.sort_order }}.{{ lesson.sort_order || lessonIndex + 1 }}</p><h4 class="mt-1 font-bold text-slate-900">{{ lesson.title }}</h4></div>
                                                    <span v-if="!canPreviewDrafts && lessonState(lesson).completed" class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-black text-emerald-700">Selesai ✓</span>
                                                    <button v-if="lesson.drive_url" type="button" :disabled="!canPreviewDrafts && !lessonState(lesson).unlocked" @click="toggleVideo(lesson)" class="rounded-xl px-4 py-2.5 text-sm font-bold disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-400" :class="activeLessonId === lesson.id ? 'border border-slate-300 text-slate-700' : 'bg-emerald-600 text-white'">{{ activeLessonId === lesson.id ? 'Tutup video' : (lessonState(lesson).unlocked || canPreviewDrafts ? 'Tonton video' : 'Terkunci') }}</button>
                                                    <span v-else-if="canPreviewDrafts" class="rounded-xl bg-slate-100 px-4 py-2.5 text-sm font-semibold text-slate-500">Link belum diisi</span>
                                                </div>
                                                <div v-if="activeLessonId === lesson.id" class="border-t border-slate-100 bg-slate-950 p-2 sm:p-3"><div class="mx-auto max-w-4xl overflow-hidden rounded-xl"><iframe :src="drivePreviewUrl(lesson.drive_url)" :title="lesson.title" class="aspect-video w-full" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen loading="lazy" /></div><div v-if="!canPreviewDrafts && !lessonState(lesson).completed" class="mx-auto mt-3 flex max-w-4xl justify-end"><button type="button" @click="completeLesson(lesson)" class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-black text-white">Tandai video selesai</button></div></div>
                                            </article>
                                        </div>
                                    </article>
                                    <Link v-if="usesBootcampFlow && !canPreviewDrafts && progressFor(selectedMaterial).post_unlocked && !progressFor(selectedMaterial).post_passed" :href="route('learning.assessments.show', [stage.slug, selectedMaterial.id, 'post'])" class="flex items-center gap-4 rounded-xl border border-indigo-300 bg-indigo-50 p-4 text-left transition hover:bg-indigo-100">
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-600 font-black text-white">3</span><span class="min-w-0 flex-1"><span class="block text-xs font-black uppercase tracking-[0.14em] text-indigo-700">Bagian akhir materi</span><span class="mt-1 block font-black text-slate-900">Mulai post-test {{ selectedMaterial.title }}</span><span class="mt-1 block text-xs text-slate-500">Nilai lulus {{ assessmentFor(selectedMaterial).passing_score }}% · Percobaan {{ progressFor(selectedMaterial).post_attempts }}/{{ assessmentFor(selectedMaterial).max_attempts }}</span></span><span class="text-xl text-indigo-600">→</span>
                                    </Link>
                                    <div v-else-if="usesBootcampFlow" class="flex items-center gap-4 rounded-xl border p-4" :class="progressFor(selectedMaterial).post_passed ? 'border-emerald-200 bg-emerald-50' : 'border-slate-200 bg-slate-100 text-slate-400'"><span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-200 font-black">{{ progressFor(selectedMaterial).post_passed ? '✓' : '3' }}</span><span><span class="block text-xs font-black uppercase tracking-[0.14em]">Post-test</span><span class="mt-1 block font-bold">{{ progressFor(selectedMaterial).post_passed ? `Lulus · Nilai ${progressFor(selectedMaterial).post_score}` : 'Selesaikan semua video untuk membuka post-test' }}</span></span></div>
                                </div>
                            </article>
                        </div>
                    </article>
                </section>

                <Link :href="route('welcome')" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50"><span>←</span> Kembali ke beranda</Link>
            </div>
        </main>
    </AuthenticatedLayout>
</template>
