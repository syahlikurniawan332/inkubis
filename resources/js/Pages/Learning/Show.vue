<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    stage: Object,
    canPreviewDrafts: Boolean,
});

const initialMaterial = props.stage.classicals?.[0]?.materials?.[0] ?? null;
const selectedMaterialId = ref(initialMaterial?.id ?? null);
const selectedSubmaterialId = ref(initialMaterial?.submaterials?.[0]?.id ?? null);
const openClassicalId = ref(props.stage.classicals?.[0]?.id ?? null);
const activeLessonId = ref(null);
const heading = computed(() => {
    const words = props.stage.name.split(' ');
    return words.length === 1
        ? { prefix: '', accent: props.stage.name }
        : { prefix: words.shift(), accent: words.join(' ') };
});

const selectedMaterial = computed(() => {
    for (const classical of props.stage.classicals ?? []) {
        const material = classical.materials.find(item => item.id === selectedMaterialId.value);
        if (material) return { ...material, classical };
    }
    return null;
});
const selectedSubmaterial = computed(() => selectedMaterial.value?.submaterials.find(item => item.id === selectedSubmaterialId.value) ?? null);

function selectMaterial(classical, material) {
    openClassicalId.value = classical.id;
    selectedMaterialId.value = material.id;
    selectedSubmaterialId.value = material.submaterials[0]?.id ?? null;
    activeLessonId.value = null;
}

function selectSubmaterial(submaterial) {
    selectedSubmaterialId.value = submaterial.id;
    activeLessonId.value = null;
}

function drivePreviewUrl(url) {
    const fileId = url?.match(/drive\.google\.com\/file\/d\/([^/]+)/)?.[1];
    return fileId ? `https://drive.google.com/file/d/${fileId}/preview` : '';
}

function toggleVideo(lesson) {
    activeLessonId.value = activeLessonId.value === lesson.id ? null : lesson.id;
}

function materialNumber(material) {
    return `${material.classical.sort_order}.${material.sort_order}`;
}

function submaterialNumber(submaterial) {
    return `${materialNumber(selectedMaterial.value)}.${submaterial.sort_order}`;
}
</script>

<template>
    <Head :title="`Materi ${stage.name}`" />
    <AuthenticatedLayout>
        <main class="min-h-[calc(100vh-4rem)] bg-gradient-to-br from-emerald-50 via-white to-teal-50 px-4 py-7 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-7xl">
                <nav class="mb-5 flex items-center gap-2 text-sm text-slate-500" aria-label="Breadcrumb"><Link :href="route('welcome')" class="hover:text-emerald-700">Materi Inkubasi</Link><span>/</span><span class="font-semibold text-slate-700">{{ stage.name }}</span></nav>

                <header class="mb-6 max-w-4xl">
                    <h1 class="text-3xl font-bold text-slate-900 sm:text-4xl"><span v-if="heading.prefix" class="mr-2">{{ heading.prefix }}</span><span class="text-emerald-600">{{ heading.accent }}</span></h1>
                    <p class="mt-2 text-base leading-relaxed text-slate-600">{{ stage.description }}</p>
                    <p v-if="canPreviewDrafts" class="mt-3 inline-flex rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-700">Mode pratinjau Super Admin menampilkan materi draf.</p>
                </header>

                <div v-if="!stage.classicals.length" class="rounded-3xl border border-slate-100 bg-white p-10 text-center shadow-sm"><div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600"><svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg></div><h2 class="text-lg font-bold text-slate-800">Materi belum tersedia</h2><p class="mt-1 text-sm text-slate-500">Materi untuk tahap ini masih disiapkan.</p></div>

                <div v-else class="grid gap-5 lg:grid-cols-[minmax(280px,0.75fr)_minmax(0,1.45fr)]">
                    <aside class="self-start rounded-3xl border border-slate-100 bg-white p-5 shadow-sm sm:p-6 lg:sticky lg:top-5">
                        <h2 class="mb-4 text-xl font-bold text-slate-900">Daftar Materi</h2>
                        <div class="space-y-3">
                            <section v-for="classical in stage.classicals" :key="classical.id" class="overflow-hidden rounded-2xl border border-slate-200">
                                <button type="button" @click="openClassicalId = openClassicalId === classical.id ? null : classical.id" class="flex w-full items-center gap-3 p-4 text-left"><span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-50 font-bold text-emerald-700">{{ classical.sort_order }}</span><span class="min-w-0 flex-1 font-bold text-slate-900">{{ classical.name }}</span><svg class="h-5 w-5 text-slate-500 transition" :class="openClassicalId === classical.id ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 9-7 7-7-7" /></svg></button>
                                <div v-if="openClassicalId === classical.id" class="space-y-1 border-t border-slate-100 p-2">
                                    <button v-for="material in classical.materials" :key="material.id" type="button" @click="selectMaterial(classical, material)" class="flex w-full items-center gap-3 rounded-xl px-3 py-3 text-left text-sm transition" :class="material.id === selectedMaterialId ? 'bg-emerald-50 font-bold text-emerald-900 ring-1 ring-emerald-100' : 'text-slate-600 hover:bg-slate-50'"><span class="flex h-8 min-w-8 shrink-0 items-center justify-center rounded-full px-1 text-xs" :class="material.id === selectedMaterialId ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-500'">{{ classical.sort_order }}.{{ material.sort_order }}</span><span class="min-w-0 flex-1">{{ material.title }}</span><span v-if="!material.is_published" class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700">Draf</span></button>
                                </div>
                            </section>
                        </div>
                    </aside>

                    <section class="rounded-3xl border border-slate-100 bg-white p-5 shadow-sm sm:p-7">
                        <div v-if="selectedMaterial">
                            <p class="text-sm font-bold text-emerald-600">Materi {{ materialNumber(selectedMaterial) }}</p>
                            <div class="mt-1 flex flex-wrap items-center gap-3"><h2 class="text-2xl font-bold text-slate-900 sm:text-3xl">{{ selectedMaterial.title }}</h2><span v-if="!selectedMaterial.is_published" class="rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-700">Draf</span></div>
                            <p class="mt-3 whitespace-pre-line leading-relaxed text-slate-600">{{ selectedMaterial.description || 'Pilih submateri untuk melihat video pembelajaran.' }}</p>

                            <div v-if="!selectedMaterial.submaterials.length" class="mt-6 rounded-2xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">Submateri belum tersedia.</div>
                            <div v-else class="mt-6 grid gap-5 xl:grid-cols-[250px_minmax(0,1fr)]">
                                <div class="space-y-2" aria-label="Daftar submateri">
                                    <button v-for="submaterial in selectedMaterial.submaterials" :key="submaterial.id" type="button" @click="selectSubmaterial(submaterial)" class="flex w-full items-start gap-3 rounded-xl border p-3 text-left transition" :class="submaterial.id === selectedSubmaterialId ? 'border-emerald-300 bg-emerald-50' : 'border-slate-200 hover:border-emerald-200'"><span class="rounded-lg bg-white px-2 py-1 text-xs font-bold text-emerald-700 shadow-sm">{{ submaterialNumber(submaterial) }}</span><span class="min-w-0 flex-1"><span class="block text-sm font-semibold text-slate-800">{{ submaterial.title }}</span><span v-if="!submaterial.is_published" class="mt-1 inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700">Draf</span></span></button>
                                </div>

                                <div v-if="selectedSubmaterial" class="min-w-0">
                                    <p class="text-xs font-bold uppercase tracking-wide text-emerald-600">Submateri {{ submaterialNumber(selectedSubmaterial) }}</p>
                                    <h3 class="mt-1 text-xl font-bold text-slate-900">{{ selectedSubmaterial.title }}</h3>
                                    <p v-if="selectedSubmaterial.description" class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ selectedSubmaterial.description }}</p>

                                    <div class="mt-4 space-y-4">
                                        <article v-for="(lesson, lessonIndex) in selectedSubmaterial.lessons" :key="lesson.id" class="rounded-2xl border p-4 transition" :class="activeLessonId === lesson.id ? 'border-emerald-400 ring-1 ring-emerald-100' : 'border-slate-200 hover:border-emerald-200'">
                                            <div class="grid gap-4 sm:grid-cols-[130px_minmax(0,1fr)] sm:items-center">
                                                <button type="button" :disabled="!lesson.drive_url" @click="toggleVideo(lesson)" class="flex aspect-video items-center justify-center rounded-xl bg-gradient-to-br from-slate-100 to-emerald-50 text-emerald-600 disabled:cursor-default" :aria-label="activeLessonId === lesson.id ? `Tutup ${lesson.title}` : `Putar ${lesson.title}`"><span class="flex h-12 w-12 items-center justify-center rounded-full bg-white shadow-sm"><svg class="ml-1 h-6 w-6" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z" /></svg></span></button>
                                                <div class="min-w-0"><p class="text-xs font-bold uppercase tracking-wide text-emerald-600">Video {{ submaterialNumber(selectedSubmaterial) }}.{{ lesson.sort_order || lessonIndex + 1 }}</p><h4 class="mt-1 text-lg font-bold text-slate-900">{{ lesson.title }}</h4><button v-if="lesson.drive_url" type="button" @click="toggleVideo(lesson)" class="mt-3 inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-700"><svg v-if="activeLessonId !== lesson.id" class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z" /></svg><svg v-else class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2" d="M6 6l12 12M18 6 6 18" /></svg>{{ activeLessonId === lesson.id ? 'Tutup Video' : 'Tonton Video' }}</button><span v-else-if="canPreviewDrafts" class="mt-3 inline-flex rounded-xl bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-500">Link belum diisi</span></div>
                                            </div>
                                            <div v-if="activeLessonId === lesson.id" class="mt-4 overflow-hidden rounded-xl bg-black"><iframe :src="drivePreviewUrl(lesson.drive_url)" :title="lesson.title" class="aspect-video w-full" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen loading="lazy" /></div>
                                        </article>
                                        <p v-if="!selectedSubmaterial.lessons.length" class="rounded-2xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">Video belum tersedia.</p>
                                    </div>
                                </div>
                            </div>

                            <Link :href="route('welcome')" class="mt-6 inline-flex items-center gap-2 rounded-xl border border-slate-300 px-4 py-2 text-sm font-bold text-slate-700 hover:bg-slate-50"><span>←</span> Kembali ke daftar materi</Link>
                        </div>
                    </section>
                </div>
            </div>
        </main>
    </AuthenticatedLayout>
</template>
