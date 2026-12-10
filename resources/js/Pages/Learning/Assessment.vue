<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({ stage: Object, material: Object, attempt: Object, durationMinutes: Number, remainingSeconds: Number, questions: Array });
const form = useForm({ answers: {}, timed_out: false });
const secondsLeft = ref(Math.max(0, props.remainingSeconds));
const autoSubmitted = ref(false);
let timer = null;

const answeredCount = computed(() => Object.keys(form.answers).length);
const formattedTime = computed(() => {
    const minutes = Math.floor(secondsLeft.value / 60).toString().padStart(2, '0');
    const seconds = (secondsLeft.value % 60).toString().padStart(2, '0');
    return `${minutes}:${seconds}`;
});
const progressWidth = computed(() => `${Math.max(0, Math.min(100, (secondsLeft.value / (props.durationMinutes * 60)) * 100))}%`);

function submit(timedOut = false) {
    if (form.processing) return;
    form.timed_out = timedOut;
    form.post(route('learning.assessments.submit', props.attempt.id));
}

function tick() {
    secondsLeft.value = Math.max(0, secondsLeft.value - 1);
    if (secondsLeft.value === 0 && !autoSubmitted.value) {
        autoSubmitted.value = true;
        clearInterval(timer);
        submit(true);
    }
}

onMounted(() => {
    if (secondsLeft.value === 0) {
        autoSubmitted.value = true;
        submit(true);
        return;
    }
    timer = window.setInterval(tick, 1000);
});
onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <Head :title="`${attempt.type === 'pre' ? 'Pre-test' : 'Post-test'} ${material.title}`" />
    <AuthenticatedLayout>
        <main class="brand-page min-h-screen px-4 py-7 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-4xl space-y-5">
                <Link :href="route('learning.show', stage.slug)" class="inline-flex items-center gap-2 text-sm font-bold text-slate-600 hover:text-emerald-700">← Kembali ke materi</Link>
                <header class="brand-hero rounded-[2rem] p-6 sm:p-8">
                    <p class="brand-kicker text-xs">{{ attempt.type === 'pre' ? 'Uji pengetahuanmu sekarang' : 'Evaluasi akhir materi' }}</p>
                    <h1 class="mt-2 text-2xl font-black text-white sm:text-3xl">{{ attempt.type === 'pre' ? 'Pre-test' : 'Post-test' }} · {{ material.title }}</h1>
                    <p class="mt-2 text-sm text-brand-100">{{ questions.length }} soal · {{ durationMinutes }} menit · Percobaan {{ attempt.attempt_number }}</p>
                </header>

                <aside class="sticky top-4 z-20 overflow-hidden rounded-2xl border bg-white shadow-lg" :class="secondsLeft <= 60 ? 'border-rose-300' : 'border-emerald-200'" aria-live="polite">
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <div><p class="text-xs font-black uppercase tracking-[0.14em]" :class="secondsLeft <= 60 ? 'text-rose-600' : 'text-emerald-700'">Sisa waktu</p><p class="mt-0.5 text-xs text-slate-500">{{ answeredCount }} dari {{ questions.length }} soal terjawab</p></div>
                        <strong class="font-mono text-3xl font-black tabular-nums" :class="secondsLeft <= 60 ? 'text-rose-600' : 'text-slate-900'">{{ formattedTime }}</strong>
                    </div>
                    <div class="h-1.5 bg-slate-100"><div class="h-full transition-all duration-1000" :class="secondsLeft <= 60 ? 'bg-rose-500' : 'bg-emerald-500'" :style="{ width: progressWidth }" /></div>
                </aside>

                <form class="space-y-4" @submit.prevent="submit(false)">
                    <fieldset v-for="(question, index) in questions" :key="question.id" class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <legend class="sr-only">Soal {{ index + 1 }}</legend>
                        <p class="text-xs font-black uppercase tracking-[0.14em] text-emerald-700">Soal {{ index + 1 }}</p>
                        <h2 class="mt-2 text-base font-bold leading-7 text-slate-900">{{ question.prompt }}</h2>
                        <div class="mt-4 grid gap-2">
                            <label v-for="option in question.options" :key="option.key" class="flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition" :class="form.answers[question.id] === option.key ? 'border-emerald-400 bg-emerald-50' : 'border-slate-200 hover:bg-slate-50'">
                                <input v-model="form.answers[question.id]" :disabled="form.processing || secondsLeft === 0" :name="`question-${question.id}`" :value="option.key" type="radio" required class="mt-1 border-slate-300 text-emerald-600">
                                <span><strong class="mr-2">{{ option.key }}.</strong>{{ option.text }}</span>
                            </label>
                        </div>
                    </fieldset>
                    <div class="flex justify-end"><button type="submit" :disabled="form.processing || answeredCount !== questions.length || secondsLeft === 0" class="rounded-xl bg-emerald-600 px-6 py-3 font-black text-white disabled:cursor-not-allowed disabled:opacity-50">{{ form.processing ? 'Mengirim...' : `Kirim jawaban (${answeredCount}/${questions.length})` }}</button></div>
                </form>
            </div>
        </main>
    </AuthenticatedLayout>
</template>
