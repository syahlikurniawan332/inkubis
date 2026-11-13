<script setup>
import { computed } from 'vue';

const props = defineProps({ points: { type: Array, default: () => [] }, height: { type: Number, default: 230 } });
const width = 720;
const pad = { left: 42, right: 18, top: 18, bottom: 42 };
const usableWidth = width - pad.left - pad.right;
const usableHeight = computed(() => props.height - pad.top - pad.bottom);
const normalized = computed(() => props.points.map((point, index) => ({
    ...point,
    score: Number(point.score || 0),
    x: pad.left + (props.points.length === 1 ? usableWidth / 2 : (index / Math.max(props.points.length - 1, 1)) * usableWidth),
    y: pad.top + (1 - Math.min(100, Math.max(0, Number(point.score || 0))) / 100) * usableHeight.value,
})));
const path = computed(() => normalized.value.map((point, index) => `${index ? 'L' : 'M'} ${point.x} ${point.y}`).join(' '));
</script>

<template>
    <div v-if="points.length" class="w-full overflow-x-auto" role="img" aria-label="Grafik perkembangan nilai KPI">
        <svg :viewBox="`0 0 ${width} ${height}`" class="min-w-[620px] w-full">
            <defs>
                <linearGradient id="progressArea" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#10b981" stop-opacity="0.24" />
                    <stop offset="1" stop-color="#10b981" stop-opacity="0" />
                </linearGradient>
            </defs>
            <g v-for="tick in [0, 25, 50, 75, 100]" :key="tick">
                <line :x1="pad.left" :x2="width - pad.right" :y1="pad.top + (1 - tick / 100) * usableHeight" :y2="pad.top + (1 - tick / 100) * usableHeight" stroke="#e2e8f0" stroke-dasharray="4 5" />
                <text :x="pad.left - 10" :y="pad.top + (1 - tick / 100) * usableHeight + 4" text-anchor="end" class="fill-slate-400 text-[11px]">{{ tick }}</text>
            </g>
            <path :d="`${path} L ${normalized[normalized.length - 1].x} ${pad.top + usableHeight} L ${normalized[0].x} ${pad.top + usableHeight} Z`" fill="url(#progressArea)" />
            <path :d="path" fill="none" stroke="#059669" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />
            <g v-for="point in normalized" :key="`${point.label}-${point.x}`">
                <circle :cx="point.x" :cy="point.y" r="6" fill="white" stroke="#059669" stroke-width="4" />
                <text :x="point.x" :y="point.y - 13" text-anchor="middle" class="fill-emerald-800 text-[12px] font-bold">{{ point.score.toFixed(0) }}</text>
                <text :x="point.x" :y="height - 13" text-anchor="middle" class="fill-slate-500 text-[11px]">{{ point.label }}</text>
            </g>
        </svg>
    </div>
    <div v-else class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 py-12 text-center">
        <p class="font-bold text-slate-700">Grafik belum tersedia</p>
        <p class="mt-1 text-sm text-slate-500">Nilai akan terlihat setelah laporan memiliki target dan realisasi.</p>
    </div>
</template>
